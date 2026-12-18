<?php
/**
 * 支付中心统一中转service
 * add by lumin
 * 2020-05-25
 * 对外只暴露此类*****************************************
 */

namespace app\pay\model\service;

use app\merchant\model\service\MerchantService;
use app\pay\model\db\PayOrderInfo;
use app\pay\model\db\PayChannel;
use app\pay\model\db\PayChannelParam;
use app\pay\model\service\env\EnvService;//用于实例化各种环境  支付宝、小程序、app、H5等等...
use app\pay\model\service\channel\ChannelService;//用户实例化各种支付通道  原生、superpay、paylinx等等...
use app\pay\model\db\PayType;

class PayService{
	private $city_id;//城市自有支付
	private $mer_id;//商家自有支付
	private $store_id;//门店自有支付（堂扫业务具备，其他业务待定）
	private $village_id;// 社区id

	public $env = [
		'wechat'      => '微信环境',
		'h5'          => 'H5环境',
		'app'         => 'APP环境',
		'wechat_mini' => '微信小程序环境',
		'alipay'      => '支付宝环境',
		'alipay_mini' => '支付宝小程序环境',
		'scrcuCash'   => '四川农信',
        'hqpay'       => '环球汇通',
	];

	public $agent = [
		'pc'          => '电脑端',
		'h5'          => '手机网页端',
		'wechat_h5'   => '微信网页端',
		'alipay'      => '支付宝网页端',
		'wechat_mini' => '微信小程序端',
		'iosapp'      => '苹果APP端',
		'androidapp'  => '安卓APP端',
		'scrcuCash'   => '四川农信',
	];

	public $channel = [//支付通道
		'wechat'    => '微信官方通道',
		'alipay'    => '支付宝官方通道',
		'wftpay'    => '平台低费率通道',
		'tianque'   => '随行付服务商通道',
		'scrcuCash' => '四川农信通道',
		'hqpay_wx'  => '环球汇通微信通道',
        'hqpay_al'  => '环球汇通支付宝通道'
	];

	public $channelType = [
		0 => 'text',//文本框
		1 => 'switch',//开关
		2 => 'richtext',//富文本
		3 => 'file',//上传文件
		4 => 'select',//下拉框
	];
	
	public function __construct($city_id = 0, $mer_id = 0, $store_id = 0, $village_id = 0){
		$this->city_id 		= $city_id;
		$this->mer_id 		= $mer_id;
		$this->store_id		= $store_id;
		$this->village_id   = $village_id;
	}

	/**
	 * 获取当前环境下的系统支付方式
	 * @param int $city_id 城市ID
	 * @param int $mer_id 商家ID
	 * @param int $store_id 城市ID
	 * @return Array 返回符合条件的支付方式
	 */
	public function payTypeList(){

		$env = new EnvService($this->city_id, $this->mer_id, $this->store_id, $this->village_id);
		$envService = $env->getEnvService();
		if($envService !== null){
			$list = $envService->payTypeList();
		}
		else{
			$list = [];
		}

		return $this->dealPaytypes($list);
	}

	/**
	 * 支付动作
	 * @param  [string] 	$business 支付业务 shop、mall、dining...
	 * @param  [int] 		$business_order_id 支付业务对应订单ID 
	 * @param  [string] 	$pay_type 支付类型 alipay、wechat、...
	 * @param  [float] 		$money    支付金额  元为单位
	 * @param  [array] 		$pay_info [
	 *                             current_score_use:积分使用数量
	 *                             current_score_deducte:积分抵扣金额
	 *                             current_system_balance:平台余额使用金额
	 *                             current_merchant_balance:商家会员卡余额使用金额
	 *                             current_qiye_balance:企业预存款使用金额
	 * ]
	 * @param  [array] 	    $extra_cfg    支付额外需要传入的信息  如：微信支付时，需要传入openid
	 * @throws \think\Exception
	 * @return [array]      [
	 *         		'type' => '',//枚举值 redirect=跳转 jssdk=微信内微信支付  sdk=原生sdk拉起(app、小程序)
	 *         		'info' => '',//返回信息，根据type不同而不同
	 *         		'orderid' => '',//支付单号（用来查询订单状态）
	 *         ]
	 * ]
	 */
	public function pay($business, $business_order_id, $pay_type = '', $money = 0, $pay_info = [], $extra_cfg = [], $rate = 1){
		if(empty($business) || empty($business_order_id)){
            fdump_api(['business' => $business,'business_order_id' => $business_order_id,'pay_type' => $pay_type,'money' => $money,'pay_info' => $pay_info,'extra_cfg' => $extra_cfg,'rate' => $rate,'msg' => '必填参数错误!'],'errPay/payServicePayLog',1);
			throw new \think\Exception("必填参数错误！");			
		}
        if (($pay_type == 'hqpay_wx' || $pay_type == 'hqpay_al')) {
            $extra_cfg['pay_type']   = $pay_type;
            $extra_cfg['order_type'] = $business;
            $pay_type = 'hqpay';
        }
		//1、生成支付订单号
		$order_no = $this->createOrderNo();
		//2、获取支付通道参数
		$paid = 0;
        $s1=microtime(true);
		if($pay_type && $money > 0){
			$env = new EnvService($this->city_id, $this->mer_id, $this->store_id, $this->village_id);
			$envService = $env->getEnvService();
			$channel = $envService->getChannel($pay_type,$business);

			if(empty($channel) || empty($channel['config'])){
                fdump_api(['channel' => $channel,'pay_type' => $pay_type,'business' => $business,'money' => $money,'pay_info' => $pay_info,'extra_cfg' => $extra_cfg,'rate' => $rate,'msg' => '支付通道未配置!'],'errPay/payServicePayLog',1);
                throw new \think\Exception("支付通道未配置！");
			}

			if(!empty($extra_cfg)){
				$channel['config'] = array_merge($channel['config'], $extra_cfg);
			}

            $pay_type != 'hqpay' && $channel['config']['pay_type'] = $pay_type;
            $s=microtime(true);
			//new 支付通道 调用第三方支付
			$channel_obj = ChannelService::getChannelService($channel['channel'], request()->agent, $channel['config']);
			$return = $channel_obj->pay($order_no, get_format_number($money*$rate), $extra_cfg);
            $n=microtime(true);
            fdump_api(['$channel_obj->pay花费时长',$n-$s,$s,$n],'microtime_0706',1);
		}
		else{
			//如果在线支付金额为0，那么直接调after_pay
			$extra = [
				'paid' => 1,
				'paid_money'  => 0,
				'paid_time' => 0,
				'paid_type' => '',
				'paid_orderid' => $order_no,
				'is_own' => 0,
				'current_score_use'		=> isset($pay_info['current_score_use_ed']) ? $pay_info['current_score_use_ed'] : 0,
				'current_score_deducte'	=> isset($pay_info['current_score_deducte_ed']) ? $pay_info['current_score_deducte_ed'] : 0,
				'current_system_balance'=> isset($pay_info['current_system_balance']) ? $pay_info['current_system_balance'] : 0,
				'current_merchant_balance'	=> isset($pay_info['current_merchant_balance']) ? $pay_info['current_merchant_balance'] : 0,
				'current_merchant_give_balance'	=> isset($pay_info['current_merchant_give_balance']) ? $pay_info['current_merchant_give_balance'] : 0,
				'current_qiye_balance'	=> isset($pay_info['current_qiye_balance']) ? $pay_info['current_qiye_balance'] : 0
			];
			$this->afterPay($business, $business_order_id, $extra);
			$return['type'] = 'pay_success';
			$redirect_url = $this->getPayResultUrl($business, $business_order_id);
			$redirect_url = is_array($redirect_url) ? $redirect_url : ['redirect_url' => $redirect_url, 'direct' => 0];
			$return['info'] = $redirect_url;
			$paid = 1;
		}
        $n1=microtime(true);
        fdump_api(['$pay_type花费时长',$n1-$s1,$s1,$n1],'microtime_0706',1);
		//写入支付订单信息表 pigcms_pay_order_info
		$pay_db = new PayOrderInfo;
		$money += $pay_info['current_score_deducte_ed'] + $pay_info['current_system_balance'] + $pay_info['current_merchant_balance'] + $pay_info['current_merchant_give_balance'] + $pay_info['current_qiye_balance'];
		if($pay_type != 'hqpay'){
            $money=$money*100;
        }
		$data = [
			'business' 				=> $business,
			'business_order_id' 	=> $business_order_id,
			'orderid' 				=> $order_no,
			'addtime' 				=> date('Y-m-d H:i:s'),
			'money' 				=> $money,
			'pay_type' 				=> $pay_type,
			'env'					=> request()->agent,
			'channel' 				=> isset($channel['channel']) ? $channel['channel'] : '',
			'pay_config' 			=> isset($channel['config']) ? $channel['config'] : [],
			'is_own'				=> isset($channel['is_own']) ? $channel['is_own'] : 0,
			'paid' 					=> $paid,
			'paid_money' 			=> 0,
			'paid_time' 			=> '',
			'paid_extra' 			=> '',
			'current_score_use'		=> isset($pay_info['current_score_use_ed']) ? $pay_info['current_score_use_ed'] : 0,
			'current_score_deducte'	=> isset($pay_info['current_score_deducte_ed']) ? $pay_info['current_score_deducte_ed']*100 : 0,
			'current_system_balance'=> isset($pay_info['current_system_balance']) ? $pay_info['current_system_balance']*100 : 0,
			'current_merchant_balance'	=> isset($pay_info['current_merchant_balance']) ? $pay_info['current_merchant_balance']*100 : 0,
			'current_merchant_give_balance'	=> isset($pay_info['current_merchant_give_balance']) ? $pay_info['current_merchant_give_balance']*100 : 0,
			'current_qiye_balance'	=> isset($pay_info['current_qiye_balance']) ? $pay_info['current_qiye_balance']*100 : 0,
			'rate' 					=> $rate,
			'chinaums_merchant_already_get' => !empty($return['merchant_get']) ?? 0
		];
		if(isset($return['extends'])){//针对某些特殊支付通道需要存储的个性化字段
			$data = array_merge($data, $return['extends']);
		}
		if (!empty($extra_cfg['pay_type']) && ($extra_cfg['pay_type'] == 'hqpay_wx' || $extra_cfg['pay_type'] == 'hqpay_al')) {
            $data['pay_type'] = $extra_cfg['pay_type'];
        }
		$insert = $pay_db->add($data);
		$return['orderid'] = $order_no;
		return $return;
	}

	/**
	 * 生成订单号（唯一）
	 * @return String 如：202005251408217989725219
	 */
	public function createOrderNo(){
		$order_id_main = date('YmdHis') . rand(10000000,99999999);

		$order_id_len = strlen($order_id_main);

		$order_id_sum = 0;

		for($i=0; $i<$order_id_len; $i++){

			$order_id_sum += (int)(substr($order_id_main,$i,1));

		}

		$osn = $order_id_main . str_pad((100 - $order_id_sum % 100) % 100,2,'0',STR_PAD_LEFT);
		return $osn;
	}

	/**
	 * 异步通知
	 * @param string $order_no 本系统支付单号
	 * @return [array] [
	 *         after_pay:true,//是否需要执行after_pay
	 *         business:'shop',//业务代号  shop=外卖...
	 *         business_order_id:11,//业务订单ID
	 *         extra:[//一些支付信息，给业务方记录
	 *         	
	 *         ]
	 * ]
	 */
	public function notice($order_no){
		if(empty($order_no)){
            fdump_api(['param' => $_POST,'order_no' => $order_no,'msg' => 'order_no 异常！'],'errPay/payServiceNoticeLog',1);
			throw new \think\Exception("order_no 异常");			
		}
		//找到本系统中的支付订单
		$pay_db = new PayOrderInfo;
		$order = $pay_db->getByOrderNo($order_no);
		if(empty($order)){
            fdump_api(['param' => $_POST,'order_no' => $order_no,'order' => $order,'msg' => '没有找到支付订单'],'errPay/payServiceNoticeLog',1);
			throw new \think\Exception("没有找到支付订单");			
		}

		if($order['paid'] == '1'){
			return [
				'after_pay' => false,//不需要执行after_pay方法了
			];
		}

		//实例化通道
		$channel_config = json_decode($order['pay_config'], true);
		$channel_obj = ChannelService::getChannelService($order['channel'], $order['env'], $channel_config);

		$notice = $channel_obj->notice();
		if(!$notice || empty($notice['paid_money'])){
            fdump_api(['param' => $_POST,'order_no' => $order_no,'order' => $order,'channel_config' => $channel_config,'notice' => $notice,'msg' => 'notice 返回有误'],'errPay/payServiceNoticeLog',1);
			throw new \think\Exception("notice 返回有误");
		}
		
		return $this->saveData($order, $notice);		
	}

	/**
	 * 前端主动查询订单状态
	 * @param string $order_no 本系统支付单号
	 * @return [array] [
	 *         after_pay:true,//是否需要执行after_pay
	 *         business:'shop',//业务代号  shop=外卖...
	 *         business_order_id:11,//业务订单ID
	 *         extra:[//一些支付信息，给业务方记录
	 * ]
	 */
	public function query($order_no){
		if(empty($order_no)){
            fdump_api(['param' => $_POST,'order_no' => $order_no,'msg' => 'order_no 异常！'],'errPay/payServiceQueryLog',1);
			throw new \think\Exception("order_no 异常");			
		}

		//找到本系统中的支付订单
		$pay_db = new PayOrderInfo;
		$order = $pay_db->getByOrderNo($order_no);
		if(empty($order)){
            fdump_api(['param' => $_POST,'order_no' => $order_no,'order' => $order,'msg' => '没有找到支付订单'],'errPay/payServiceQueryLog',1);
			throw new \think\Exception("没有找到支付订单");			
		}

		if($order['paid'] == '1'){
			return [
				'after_pay' => false,//不需要执行after_pay方法了
				'business' => $order['business'],
				'business_order_id' => $order['business_order_id'],
			];
		}

		//实例化通道
		$channel_config = json_decode($order['pay_config'], true);
		$channel_obj = ChannelService::getChannelService($order['channel'], $order['env'], $channel_config);

		$result = $channel_obj->query($order_no);
		if(!$result || empty($result['paid_money'])){
		    if ($order['channel'] == 'hqpay') {
                fdump_api(['param' => $_POST,'order_no' => $order_no,'order' => $order,'channel_config' => $channel_config,'result' => $result,'msg' => '未支付'],'errPay/payServiceNoticeLog',1);
                throw new \think\Exception("未支付");
            }
            fdump_api(['param' => $_POST,'order_no' => $order_no,'order' => $order,'channel_config' => $channel_config,'result' => $result,'msg' => 'query 返回有误'],'errPay/payServiceNoticeLog',1);
            throw new \think\Exception("query 返回有误");
		}

		return $this->saveData($order, $result);		
	}

	/**
	 * 退款service
	 * @param  [string] $order_no     支付单号
	 * @param  [float] $refund_money 退款金额 不传则默认全部退款 不可以填0  (元为单位)
	 * @return [array]               [
	 *         refund_no : 退款单号
	 *         refund_money: 退款金额 （单位：元）
	 * ]
	 */
	public function refund($order_no, $refund_money = false){
		if(empty($order_no)){
            fdump_api(['param' => $_POST,'order_no' => $order_no,'refund_money' => $refund_money,'msg' => 'order_no 支付单号传递异常'],'errPay/payServiceRefundLog',1);
			throw new \think\Exception("order_no 支付单号传递异常");
		}
		if($refund_money !== false && !$refund_money){
            fdump_api(['param' => $_POST,'order_no' => $order_no,'refund_money' => $refund_money,'msg' => 'refund_money 退款金额传递有误'],'errPay/payServiceRefundLog',1);
			throw new \think\Exception("refund_money 退款金额传递有误");
		}

		//找到本系统中的支付订单
		$pay_db = new PayOrderInfo;
		$order = $pay_db->getByOrderNo($order_no);
		if(empty($order)){
            fdump_api(['param' => $_POST,'order_no' => $order_no,'order' => $order,'refund_money' => $refund_money,'msg' => '没有找到支付订单'],'errPay/payServiceRefundLog',1);
			throw new \think\Exception("没有找到支付订单");			
		}

		if($order['paid'] == '0'){
            fdump_api(['param' => $_POST,'order_no' => $order_no,'order' => $order,'refund_money' => $refund_money,'msg' => '该笔订单未支付'],'errPay/payServiceRefundLog',1);
			throw new \think\Exception("该笔订单未支付");
		}

		if($order['refund'] == '2'){
            fdump_api(['param' => $_POST,'order_no' => $order_no,'order' => $order,'refund_money' => $refund_money,'msg' => '该笔订单已全额退款'],'errPay/payServiceRefundLog',1);
			throw new \think\Exception("该笔订单已全额退款");
		}
        $refund_money = $refund_money ? ($order['channel'] == 'hqpay' ? $refund_money : intval($refund_money*100)) : $order['paid_money'];
		if($order['refund_money'] + $refund_money > $order['paid_money']){
            fdump_api(['param' => $_POST,'order_no' => $order_no,'order' => $order,'refund_money' => $refund_money,'msg' => '剩余退款金额不足'],'errPay/payServiceRefundLog',1);
			throw new \think\Exception("剩余退款金额不足");
		}

		//实例化通道
		$channel_config = json_decode($order['pay_config'], true);
		$channel_obj = ChannelService::getChannelService($order['channel'], $order['env'], $channel_config);

		$result = $channel_obj->refund($order_no, $order['paid_money'], get_format_number(($refund_money/100)*$order['rate']*100), $order['paid_extra']);
		if(!$result || !isset($result['refund_no'])){
            fdump_api(['param' => $_POST,'order_no' => $order_no,'result' => $result,'order' => $order,'money' => get_format_number(($refund_money/100)*$order['rate']*100),'refund_money' => $refund_money,'msg' => 'refund 返回有误'],'errPay/payServiceRefundLog',1);
			throw new \think\Exception("refund 返回有误");
		}

		$save_data = [
			'refund' => $order['refund_money'] + $refund_money > $order['paid_money'] ? 2 : 1,
			'refund_money' => $order['refund_money'] + $refund_money,
			'refund_nums' => $order['refund_nums']+1,
			'refund_last_time' => date('Y-m-d H:i:s')
		];
		if($pay_db->updateById($order['id'], $save_data)){
			return [
				'refund_no' => $result['refund_no'],
				'refund_money' => $refund_money/100
			];
		}
		else{
            fdump_api(['param' => $_POST,'order_no' => $order_no,'order' => $order,'save_data' => $save_data,'msg' => '更新退款信息失败'],'errPay/payServiceRefundLog',1);
			throw new \think\Exception("更新退款信息失败！");
		}
		
	}


	private function saveData($order, $data){
		$data['paid_money'] = get_format_number($data['paid_money']/$order['rate']);
		$save_data = [
			'paid' => 1,
			'paid_money' => $data['paid_money'],
			'paid_time' => $data['paid_time'],
			'paid_extra' => $data['transaction_no']
		];
		$pay_db = new PayOrderInfo;
		if($pay_db->updateById($order['id'], $save_data)){
		    $paid_money=$data['paid_money']/100;
		    if($order['channel'] == 'hqpay'){
                $paid_money = $data['paid_money'];
            }
			return [
				'after_pay' => true,
				'business' => $order['business'],
				'business_order_id' => $order['business_order_id'],
				'extra' => [
					'paid' => 1,
					'paid_money' => $paid_money,
					'paid_time' => $data['paid_time'],
					'paid_type' => $order['pay_type'],
					'paid_orderid' => $order['orderid'],
					'is_own' => $order['is_own'],
                    'env' => $order['env']
				]
			];
		}
		else{
            fdump_api(['param' => $_POST,'data' => $data,'order' => $order,'save_data' => $save_data,'msg' => '更新退款信息失败'],'errPay/payServiceSaveDataLog',1);
			throw new \think\Exception("更新订单信息失败！");
		}		
	}

	/**
     * 支付成功后回调各个业务方
     * @param  [string] $order_type 业务方代号  shop=外卖 mall=商城 ....
     * @param  [int] $order_id   业务方订单ID
     * @param  [array] $extra   [
     *                          paid => 1,//1=已支付
     *                          paid_money => 1.00, //支付金额  元为单位
     *                          paid_time => 467312145,//支付时间  时间戳
     *                          paid_type => wechat,//支付方式
     *                          paid_orderid => 202006021523143182448438,//支付单号
     *                          is_own => 0,//0=非自有支付 1=商家自有 2=店铺自有 3=城市自有
     *                          current_score_use:积分使用数量
 	 *                          current_score_deducte:积分抵扣金额
 	 *                          current_system_balance:平台余额使用金额
     *                          current_merchant_balance:商家会员卡余额使用金额
     *                          current_merchant_give_balance:商家会员卡赠送余额使用金额
     *                          current_qiye_balance:企业预存款使用金额
     * ]
     */
    public function afterPay($order_type, $order_id, $extra){
    	
    	if(isset($extra['paid_orderid']) && !isset($extra['current_score_use'])){    
    		$pay_db = new PayOrderInfo;
    		$order_info = $pay_db->getByOrderNo($extra['paid_orderid']);	    		
    		$extra['current_score_use'] = $order_info['current_score_use'];
    		$extra['current_score_deducte'] = $order_info['current_score_deducte']/100;
    		$extra['current_system_balance'] = $order_info['current_system_balance']/100;
    		$extra['current_merchant_balance'] = $order_info['current_merchant_balance']/100;
    		$extra['current_merchant_give_balance'] = $order_info['current_merchant_give_balance']/100;
    		$extra['current_qiye_balance'] = $order_info['current_qiye_balance']/100;
    	}

        $is_hqpay=0;
        if(isset($extra['paid_type']) && isset($extra['env'])){
            $paid_type=[
                'hqpay_wx'  =>  2,//微信
                'hqpay_al'  =>  3 //支付宝
            ];
            $env=[
                'pc'           =>  1, //电脑端
                'h5'           =>  2, //手机网页端
                'wechat_h5'    =>  3, //微信网页端
                'wechat_mini'  =>  4, //微信小程序端
                'alipay'       =>  5, //支付宝网页端
                'iosapp'       =>  6, //苹果APP端
                'androidapp'   =>  7, //安卓APP端
            ];
            if(in_array($extra['paid_type'],['hqpay_wx','hqpay_al'])){
                $is_hqpay=1;
                $extra['hqpay_type']=$extra['paid_type'];
                $extra['hqpay_env']=$extra['env'];
                $extra['hqpay_source']=($extra['paid_type'] == 'hqpay_wx') ? 'weixin' : 'alipay';
                $extra['hqpay_pay']= isset($env[$extra['env']]) ? $paid_type[$extra['paid_type']].$env[$extra['env']] : 0;
                fdump_api(['环球回调参数'.__LINE__,$order_type, $order_id, $extra],'hq_pay/afterPay',1);
            }
        }
        $extra['is_hqpay']=$is_hqpay;
        switch ($order_type) {
            case 'dining':
                #  这里调用餐饮的service
                $business = new \app\foodshop\model\service\order\DiningOrderPayService;
                break;
			case 'group':
				$business = new \app\group\model\service\order\GroupOrderService;
				break;
            case 'package_room': //todo 社区=>房间套餐
				$business = new \app\community\model\service\PackageRoomOrderService;
				break;
			case 'package':   //todo 社区=>功能套餐
				$business = new \app\community\model\service\PackageOrderService;
				break;
			case 'village_pay': //todo 社区=>老版支付
				$business = new \app\community\model\service\VillagePayOrderService;
				break;
			case 'mall':
				$business = new \app\mall\model\service\MallOrderCombineService;
				break;
			case 'shop':
				$business = new \app\shop\model\service\order\ShopOrderPayService;
				break;

			case 'house_meter': //todo 社区=>电表
				$business = new \app\community\model\service\HouseMeterPayService;
                break;
			case 'reward':
				$business = new \app\reward\model\service\order\RewardOrderPayService;
				break;

            case 'pile':  //todo 社区=>充电桩
                $business = new \app\community\model\service\PileOrderPayService;
                break;

            case 'village_new_pay': //todo 社区=>新版物业
                $business = new \app\community\model\service\NewPayService();
                break;

            default:
                break;
        }
        $business->afterPay($order_id, $extra);
    }

    /**
     * 支付成功后回调各个业务方
     * @param  [string] $order_type 业务方代号  shop=外卖 mall=商城 ....
     * @param  [int] $order_id   业务方订单ID
     * @return 跳转地址
     */
    public function getPayResultUrl($order_type, $order_id, $deal=true){

        switch ($order_type) {
            case 'dining':
                #  这里调用餐饮的service
            	$business = new \app\foodshop\model\service\order\DiningOrderPayService;
                break;
			case 'group':
				$business = new \app\group\model\service\order\GroupOrderService;
				break;
            case 'package_room':
				$business = new \app\community\model\service\PackageRoomOrderService;
				break;
			case 'package':
				$business = new \app\community\model\service\PackageOrderService;
				break;
			case 'village_pay':
				$business = new \app\community\model\service\VillagePayOrderService;
				break;
			case 'mall':
				$business = new \app\mall\model\service\MallOrderCombineService;
				break;
			case 'shop':
				$business = new \app\shop\model\service\order\ShopOrderPayService;
				break;

			case 'house_meter':
				$business = new \app\community\model\service\HouseMeterPayService;
                break;
			case 'reward':
				$business = new \app\reward\model\service\order\RewardOrderPayService;
				break;

            case 'pile':
                $business = new \app\community\model\service\PileOrderPayService;
                break;

            case 'village_new_pay':
                $business = new \app\community\model\service\NewPayService;
                break;

            default:
                break;
        }
        $redirect_url = $business->getPayResultUrl($order_id);
        $redirect_url = is_array($redirect_url) && $deal ? $redirect_url['redirect_url'] : $redirect_url;
        return $redirect_url;
    }

    /**
     * 获取允许的在线支付方式
     * @return 二维数组
     */
    public function getAllowPaytypes($where=[]){
    	$data = (new PayType)->getSome($where);
    	return $this->dealPaytypes($data->toArray());
    }

    /**
     * 自动添加商家支付配置
     * @return 二维数组
     */
    public function addPayChannelByMerId($merId){
        if(empty($merId)){
            return false;
        }

        // 添加商家支付配置
        $saveData = [
            [
                'pay_type' => 'wechat',
                'channel' => 'wechat',
                'env' => 'wechat',
                'mer_id' => $merId
            ], // 微信公众号官方通道

            [
                'pay_type' => 'wechat',
                'channel' => 'wechat',
                'env' => 'wechat_mini',
                'mer_id' => $merId
            ], // 微信小程序官方通道
        ];
        (new PayChannel())->addAll($saveData);
        return $saveData;
    }

    /**
     * 获取单个支付方式详情
     * @param string $code 支付方式标识
     */
    public function getSingleByCode($code){
    	$data = (new PayType)->getOne(['code'=>$code]);
    	$data = $this->dealPaytypes([$data]);
    	return $data ? $data[0] : [];
    }

    /**
     * 处理支付方式数据
     * @param  支付方式二维数组
     * @return 处理后的二维数组
     */
    public function dealPaytypes($data){
    	if(empty($data)) return [];
    	foreach ($data as $key => $value) {
    		$data[$key]['icon'] = cfg('site_url').$value['icon'];
    	}
    	return $data;
    }

    /**
     * 获取某个支付方式下的通道，并按环境分组返回(系统后台使用)
     * @param string $code 支付方式标识
     * @param int $mer_id 商家ID
     * @param int $store_id 门店ID
     * @param int $city_id 城市ID
     * @return  按环境分组返回
     */
    public function getChannelByCode($code, $mer_id = 0, $store_id = 0, $city_id = 0){
    	if(empty($code)) return [];
    	$where = [
    		'mer_id' => $mer_id,
    		'store_id' => $store_id,
    		'city_id' => $city_id,
    		'pay_type' => $code
    	];
    	$all_channel = (new PayChannel)->getSome($where, true, 'id asc')->toArray();
        // 自动添加商家支付配置
    	if(empty($all_channel) && $mer_id){
    	    $this->addPayChannelByMerId($mer_id);
            $all_channel = (new PayChannel)->getSome($where, true, 'id asc')->toArray();
        }

    	$group = [];//按环境分组
    	foreach ($all_channel as $key => $value) {
    		$value['channel_name'] = $this->getChannelName($value['pay_type'], $value['channel']);
    		if(!isset($group[$value['env']])){
    			$group[$value['env']] = [];
    		}
    		$group[$value['env']][] = $value;
    	}
    	return $group;
    }

    /**
     * 获取通道名称
     */
    public function getChannelName($pay_type, $channel){
    	if($pay_type == $channel){
    		return '官方通道';
    	}
    	if('wftpay' == $channel){
    		return '平台低费率通道';
    	}
    	if('scrcuCash' == $channel){
    		return '四川农信通道';
    	}
    	if('scrcu' == $channel){
    		return '四川农信通道';
    	}
    	return $channel.'通道';
    }

    /**
     * 获取通道配置参数
     * @param  [type] $cid 通道ID
     * @return [type]      配置参数数组
     */
    public function getChannelParam($cid){
    	if(empty($cid)) return [];
    	$pay_channel_param = new PayChannelParam;
    	$data = $pay_channel_param->getList(['channel_id'=>$cid]);
        $data = $data->toArray();
    	if(empty($data)){
    	    $this->addChannelParam($cid);
    	    $data = $pay_channel_param->getList(['channel_id'=>$cid]);
        }
    	return $data;
    }

    /**
     * 自动添加通道配置参数
     * @return 二维数组
     */
    public function addChannelParam($cid){
        if(empty($cid)){
            return false;
        }
        $channel = $this->getChannelInfo($cid);
		$saveData = [];
       if($channel['pay_type'] == 'wechat' && $channel['env'] == 'wechat' && $channel['channel'] == 'wechat'){
           // 微信公众号官方通道
           $saveData = [
               [
                   'channel_id' => $cid,
                   'title' => 'APPID',
                   'name' => 'pay_weixin_appid',
                   'type' => 0,
                   'orderby' => 100,
                   'tips' => '',
                   'options' => '',
               ],
               [
                   'channel_id' => $cid,
                   'title' => '商户号',
                   'name' => 'pay_weixin_mchid',
                   'type' => 0,
                   'orderby' => 90,
                   'tips' => '',
                   'options' => '',
               ],
               [
                   'channel_id' => $cid,
                   'title' => '签名秘钥',
                   'name' => 'pay_weixin_key',
                   'type' => 0,
                   'orderby' => 80,
                   'tips' => '',
                   'options' => '',
               ],
               [
                   'channel_id' => $cid,
                   'title' => 'APPSECRET',
                   'name' => 'pay_weixin_appsecret',
                   'type' => 0,
                   'orderby' => 70,
                   'tips' => '',
                   'options' => '',
               ],
               [
                   'channel_id' => $cid,
                   'title' => '支付证书',
                   'name' => 'pay_weixin_client_cert',
                   'type' => 3,
                   'orderby' => 60,
                   'tips' => '微信支付证书，在微信商家平台中可以下载！文件名一般为apiclient_cert.pem',
                   'options' => '',
               ],
               [
                   'channel_id' => $cid,
                   'title' => '支付证书秘钥',
                   'name' => 'pay_weixin_client_key',
                   'type' => 3,
                   'orderby' => 50,
                   'tips' => '微信支付证书密钥，在微信商家平台中可以下载！文件名一般为apiclient_key.pem',
                   'options' => '',
               ],
           ];

       }elseif($channel['pay_type'] == 'wechat' && $channel['env'] == 'wechat_mini' && $channel['channel'] == 'wechat'){
           // 微信小程序官方通道
           $saveData = [
               [
                   'channel_id' => $cid,
                   'title' => 'APPID',
                   'name' => 'pay_wxapp_appid',
                   'type' => 0,
                   'orderby' => 100,
                   'tips' => '',
                   'options' => '',
               ],
               [
                   'channel_id' => $cid,
                   'title' => '商户号',
                   'name' => 'pay_wxapp_mchid',
                   'type' => 0,
                   'orderby' => 90,
                   'tips' => '',
                   'options' => '',
               ],
               [
                   'channel_id' => $cid,
                   'title' => '签名秘钥',
                   'name' => 'pay_wxapp_key',
                   'type' => 0,
                   'orderby' => 80,
                   'tips' => '',
                   'options' => '',
               ],
               [
                   'channel_id' => $cid,
                   'title' => 'APPSECRET',
                   'name' => 'pay_wxapp_appsecret',
                   'type' => 0,
                   'orderby' => 70,
                   'tips' => '',
                   'options' => '',
               ],
               [
                   'channel_id' => $cid,
                   'title' => '支付证书',
                   'name' => 'pay_weixin_client_cert',
                   'type' => 3,
                   'orderby' => 60,
                   'tips' => '微信支付证书，在微信商家平台中可以下载！文件名一般为apiclient_cert.pem',
                   'options' => '',
               ],
               [
                   'channel_id' => $cid,
                   'title' => '支付证书秘钥',
                   'name' => 'pay_wxapp_cert_key',
                   'type' => 3,
                   'orderby' => 50,
                   'tips' => '微信支付证书密钥，在微信商家平台中可以下载！文件名一般为apiclient_key.pem',
                   'options' => '',
               ],
           ];
       }
	   if($saveData){
        (new PayChannelParam())->addAll($saveData);
	   }
        return $saveData;
    }

    /**
     * 获取通道基本信息
     */
    public function getChannelInfo($cid){
    	if(empty($cid)) return [];
    	return (new PayChannel)->getOne(['id'=>$cid])->toArray();
    }

    /**
     * 获取某个通道的所有兄弟通道
     */
    public function getMyBrothersChannel($cid, $switch = 1){
    	if(empty($cid)) return [];
    	$current = $this->getChannelInfo($cid);
    	$where = [
    		['pay_type', '=', $current['pay_type']],
    		['env', '=', $current['env']],
    		['id', '<>', $cid],
            ['mer_id', '=', $current['mer_id']]
    	];
    	if($switch){
    		$where[] = ['switch', '=', 1];
    	}
    	$data = (new PayChannel)->getSome($where)->toArray();
    	return $data;
    }

    /**
     * 修改通道参数
     * @param  [type] $cid  通道ID
     * @param  [type] $data 通道参数信息（必须包含open_this）
     * @return [type]       [description]
     */
    public function updateChannnelParams($cid, $data){
    	if(!isset($data['open_this'])){
    		return false;
    	}

    	$saveData = ['switch'=>($data['open_this'] ? 1 : 0)];
		if(isset($data['rate'])){
			$saveData['rate'] = $data['rate'];
		}
    	$update = (new PayChannel)->updateThis(['id'=>$cid], $saveData);
    	unset($data['open_this']);
		if(isset($data['rate'])){
			unset($data['rate']);
		}
		
    	foreach ($data as $key => $value) {
    		$save = [];
    		$save['value'] = $value;
    		$up = (new PayChannelParam)->updateThis(['name'=>$key,'channel_id'=>$cid], $save);
    	}
    	return true;
    }

    /**
     * 关闭通道
     * @param  [type] $cids 通道ID数组
     */
    public function shutdownChannels($cids){
    	if(empty($cids)) return ;
    	(new PayChannel)->updateThis([['id','in',$cids]], ['switch'=>0]);
    	return ;
    }

    public function getPayOrderInfo($orderid){
        return (new PayOrderInfo)->getByOrderNo($orderid)->toArray();
    }

    public function getByExtendsField($where){
    	return (new PayOrderInfo)->getOne($where)->toArray();	
    }

    /**
     * 获取支付单
     * @param  Array|String $orderids 支付单号，可以是一个支付单一维数组，也可以单独的一个单号
     * @return [type]           [description]
     */
    public function getPayOrders($orderids, $where = []){
    	if(empty($orderids)) return [];
    	
    	if(is_array($orderids)){
    		$where[] = ['orderid', 'in', $orderids];
    	}else{
    		$where[] = ['orderid', '=', $orderids];
    	}
    	$data = (new PayOrderInfo)->getSome($where)->toArray();
    	return $data;
    }

    /**
     * 商家通过设备扫描用户的付款码支付
     * $auth_code  用户的付款码
     * $money      需要支付的金额
     * return bool|Array  
     * 		[
     * 			status:,//1=支付成功  2=用户支付中  0=支付失败
     * 			pay_type:,//支付方式
     * 			order_no:,//支付单号（查询时候使用）
     * 			is_own:,//1=商户自有 2=门店自有支付 3=城市自有支付
     * 		]
     */
    public function scanPay($auth_code, $money){
		if(empty($auth_code)){
            fdump_api(['param' => $_POST,'auth_code' => $auth_code,'money' => $money,'msg' => '付款码必传'],'errPay/payServiceScanPayLog',1);
			throw new \think\Exception("付款码必传！");	
		}
		if(in_array(substr($auth_code, 0, 2), ['10','11','12','13','14','15'])){//只有微信的提供了规则
			$pay_type = 'wechat';
		}
		else{
			$pay_type = 'alipay';	
		}
    	//判断支付方式，拿到对应的支付环境参数
		switch ($pay_type) {
			case 'wechat':
				$point_agent = 'wechat_h5';
				break;
			case 'alipay':
				$point_agent = 'h5';
				break;
			default:
                fdump_api(['param' => $_POST,'auth_code' => $auth_code,'money' => $money,'pay_type' => $pay_type,'msg' => '不支持的支付方式'],'errPay/payServiceScanPayLog',1);
				throw new \think\Exception("不支持的支付方式！");	
				break;
		}
		if($money <= 0){
            fdump_api(['param' => $_POST,'auth_code' => $auth_code,'money' => $money,'msg' => '不支持的支付金额'],'errPay/payServiceScanPayLog',1);
			throw new \think\Exception("不支持的支付金额！");	
		}
    	//1、生成支付订单号
		$order_no = $this->createOrderNo();

		$env = new EnvService($this->city_id, $this->mer_id, $this->store_id, $this->village_id);
		$envService = $env->getEnvService($point_agent);//就用普通H5的配置参数吧
		$channel = $envService->getChannel($pay_type,'scanpay');

		if(empty($channel) || empty($channel['config'])){
            fdump_api(['param' => $_POST,'auth_code' => $auth_code,'money' => $money,'msg' => '支付通道未配置'],'errPay/payServiceScanPayLog',1);
			throw new \think\Exception("支付通道未配置！");	
		}
		$channel['config']['pay_type'] = $pay_type;

		//new 支付通道 调用第三方支付
		$channel_obj = ChannelService::getChannelService($channel['channel'], $point_agent, $channel['config']);
		$return = $channel_obj->scanPay($auth_code, $order_no, $money, $pay_type);

		//写入支付订单信息表 pigcms_pay_order_info
		$pay_db = new PayOrderInfo;
		$data = [
			'business' 				=> 'scanpay',
			'business_order_id' 	=> 0,
			'orderid' 				=> $order_no,
			'addtime' 				=> date('Y-m-d H:i:s'),
			'money' 				=> $money*100,
			'pay_type' 				=> $pay_type,
			'env'					=> $point_agent,
			'channel' 				=> isset($channel['channel']) ? $channel['channel'] : '',
			'pay_config' 			=> isset($channel['config']) ? $channel['config'] : [],
			'is_own'				=> isset($channel['is_own']) ? $channel['is_own'] : 0,
			'paid' 					=> 0,
			'paid_money' 			=> 0,
			'paid_time' 			=> '',
			'paid_extra' 			=> '',
			'current_score_use'		=> 0,
			'current_score_deducte'	=> 0,
			'current_system_balance'=> 0,
			'current_merchant_balance'	=> 0,
			'current_merchant_give_balance'	=> 0,
			'current_qiye_balance'	=> 0,
		];
		if($return['status'] == 1){
			$data['paid'] = 1;
			$data['paid_money'] = $channel['channel'] == 'hqpay' ? $money : $money*100;
			$data['paid_time'] = time();//date('Y-m-d H:i:s');
			$data['paid_extra'] = $return['transaction_no'] ?? '未回传';
			$insert = $pay_db->add($data);
			return [
				'status' => 1,//1=支付成功 2=用户支付中（需要调用查询service）
				'pay_type' => $pay_type,
				'order_no' => $order_no,
				'transaction_no' => $return['transaction_no'] ?? '',
				'is_own' => $channel['is_own']
			];
		}
		elseif($return['status'] == 2){
			$insert = $pay_db->add($data);
			return [
				'status' => 2,//1=支付成功 2=用户支付中（需要调用查询service）
				'pay_type' => $pay_type,
				'order_no' => $order_no,
				'is_own' => $channel['is_own']
			];	
		}
		return false;
    }

    /**
     * 商家通过设备扫描用户付款码  查询接口
     * @param  [type] $order_no [description]
     * @param  [type] $pay_type [description]
     * @return [
     * 			status:,//1=支付成功  2=用户支付中  0=支付失败
     * 			pay_type:,//支付方式
     * 			order_no:,//支付单号（查询时候使用）
     * 			is_own:,//1=商户自有 2=门店自有支付 3=城市自有支付
     * 		]
     */
    public function queryScanPay($order_no, $pay_type){
    	//判断支付方式，拿到对应的支付环境参数
		switch ($pay_type) {
			case 'wechat':
				$point_agent = 'wechat_h5';
				break;
			case 'alipay':
				$point_agent = 'h5';
				break;
			default:
                fdump_api(['param' => $_POST,'order_no' => $order_no,'pay_type' => $pay_type,'msg' => '不支持的支付方式'],'errPay/payServiceQueryScanPayLog',1);
				throw new \think\Exception("不支持的支付方式！");	
				break;
		}

		//找到本系统中的支付订单
		$pay_db = new PayOrderInfo;
		$order = $pay_db->getByOrderNo($order_no);
		if(empty($order)){
            fdump_api(['param' => $_POST,'order_no' => $order_no,'order' => $order,'msg' => '没有找到支付订单'],'errPay/payServiceQueryScanPayLog',1);
			throw new \think\Exception("没有找到支付订单");			
		}
		//实例化通道
		$channel_config = json_decode($order['pay_config'], true);
		$channel_obj = ChannelService::getChannelService($order['channel'], $order['env'], $channel_config);

		// $env = new EnvService($this->city_id, $this->mer_id, $this->store_id);
		// $envService = $env->getEnvService($point_agent);//就用普通H5的配置参数吧
		// $channel = $envService->getChannel($pay_type);

		// if(empty($channel) || empty($channel['config'])){
		// 	throw new \think\Exception("支付通道未配置！");	
		// }
		// $channel['config']['pay_type'] = $pay_type;

		// //new 支付通道 调用第三方支付
		// $channel_obj = ChannelService::getChannelService($channel['channel'], $point_agent, $channel['config']);
		$return = $channel_obj->query($order_no);
		if(isset($return['status'])){
			if($return['status'] == 2){
				return [
					'status' => 2,//1=支付成功 2=用户支付中（需要调用查询service）
					'pay_type' => $pay_type,
					'order_no' => $order_no,
					'is_own' => $order['is_own']
				];
			}
			elseif($return['status'] == 1){
				$save_data = [
					'paid' => 1,
					'paid_money' => $order['money'],
					'paid_time' => date('Y-m-d H:i:s'),
					'paid_extra' => $return['transaction_no'] ?? '未回传'
				];
				$pay_db->updateById($order['id'], $save_data);
				return [
					'status' => 1,//1=支付成功 2=用户支付中（需要调用查询service）
					'pay_type' => $pay_type,
					'order_no' => $order_no,
					'is_own' => $order['is_own'],
					'transaction_no' => $return['transaction_no'] ?? '',
				];
			}
		}
		return [
				'status' => 0,//0=支付失败 1=支付成功 2=用户支付中（需要调用查询service）
				'pay_type' => $pay_type,
				'order_no' => $order_no,
				'is_own' => $order['is_own']
			];
    }

    /**
     * 通过支付单号获取支付单对应的信息
     * @param  [type] $order_nos 支付单号一维数组
     * @return [type]            以支付单号为键名的二维数组
     */
    public function getPayOrderData($order_nos){
    	if(empty($order_nos)) return [];
    	$pay_db = new PayOrderInfo;
    	$where = [
    		['orderid', 'in', $order_nos]
    	];
    	$data = $pay_db->getSome($where, 'orderid, pay_type, env, channel, paid_extra')->toArray();
    	$return = [];
    	$pay_type_db = new PayType;
    	foreach ($data as $key => $value) {
    		if($value['pay_type']){
	    		$now_pay_type = $pay_type_db->getOne([['code','=', $value['pay_type']]])->toArray();
	    	}
    		$temp = [
    			'pay_type' => $value['pay_type'],
    			'pay_type_txt' => $now_pay_type['text'] ?? '余额支付',
    			'env' => $value['env'],
    			'env_txt' => $this->agent[$value['env']] ?? '未知',
    			'channel' => $value['channel'],
    			'channel_txt' => $this->channel[$value['channel']] ?? '未知',
    			'transaction_no' => $value['paid_extra']
    		];
    		$return[$value['orderid']] = $temp;
    	}
    	return $return;
    }

    /**
     * 通过业务订单ID获取支付单信息
     * @param  [type] $business          [description]
     * @param  [type] $business_order_id [description]
     * @return [type]                    [description]
     */
    public function getByBusinessOrderId($business, $business_order_id){
    	$where = [
    		['business', '=', $business],
    		['business_order_id', '=', $business_order_id],
    		['paid', '=', 1],
    	];
    	$pay_db = new PayOrderInfo;
    	$data = $pay_db->getSome($where, 'orderid, pay_type, env, channel, paid_extra');
    	if(empty($data)){
    		return [];
    	}
    	return $data->toArray();
    }

    /**
     * 获取支付方式展示文字
     * @param  string  $pay_type                    在线支付方式
     * @param  integer $money_score                 积分抵扣金额
     * @param  integer $money_system_balance        平台余额
     * @param  integer $money_merchant_balance      商家余额
     * @param  integer $money_merchant_give_balance 商家赠送余额
     * @param  integer $money_qiye_balance          企业预存款余额
     * @return [type]                               [description]
     */
    public function getPayTypeText($pay_type = '', $money_score = 0, $money_system_balance = 0, $money_merchant_balance = 0, $money_merchant_give_balance = 0, $money_qiye_balance = 0){
    	$text = [];
    	switch ($pay_type) {
    		case 'wechat':
    			$text[] = '微信支付';
    			break;
    		case 'alipay':
    			$text[] = '支付宝支付';
    			break;    		
    		default:
    			if($pay_type) $text[] = '未知的在线支付方式';    			
    			break;
    	}
    	if($money_score > 0){
    		$text[] = '积分抵扣';
    	}
    	if($money_system_balance > 0){
    		$text[] = '平台支付';
    	}
    	if($money_merchant_balance > 0 || $money_merchant_give_balance > 0){
    		$text[] = '商家会员卡余额';
    	}
    	if($money_qiye_balance > 0){
    		$text[] = '企业预存款余额';
    	}
    	return $text ? implode(' + ', $text) : '待付款';
    }
}