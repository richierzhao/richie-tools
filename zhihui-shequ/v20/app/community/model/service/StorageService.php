<?php
/**
 * @author : liukezhu
 * @date : 2021/11/17
 */
namespace app\community\model\service;

use app\common\model\db\UserMoneyList;
use app\community\model\db\HouseNewChargeProject;
use app\community\model\db\HouseNewPayOrder;
use app\community\model\db\HouseNewPayOrderSummary;
use app\community\model\db\HouseVillage;
use app\community\model\db\HouseVillageParkingPosition;
use app\community\model\db\HouseVillageUserBind;
use app\community\model\db\PlatOrder;
use app\community\model\db\User;
use app\community\model\db\UserRechargeOrder;
use app\community\model\db\UserSet;
use Dompdf\Dompdf;
use think\facade\Db;
use think\facade\Request;
use app\community\model\db\HouseVillageUserVacancy;

class StorageService{


    public $charge_type;
    public $usr_set;
    public $HouseNewChargeService;
    public $UserRechargeOrder;
    public $HouseVillageUserBind;
    public $HouseVillageUserService;
    public $HouseNewPayOrder;
    public $UserMoneyList;
    public $UserService;
    public $UserSet;
    public $User;
    public $HouseVillageUserVacancy;
    public $HouseVillageService;
    public $HouseNewCashierService;
    public $HouseVillage;
    public $HouseVillageParkingPosition;
    public $HouseNewChargeProject;
    public $HouseNewPayOrderSummary;
    public $Dompdf;
    public $HousePropertyService;
    public $PlatOrder;

    public function __construct()
    {
        $this->charge_type=['electric','water','gas'];
        $this->usr_set=[
            'water'=>'is_water_automat',
            'electric'=>'is_electric_automat',
            'gas'=>'is_gas_automat',
        ];
        $this->HouseNewChargeService =  new HouseNewChargeService();
        $this->UserRechargeOrder =  new UserRechargeOrder();
        $this->HouseVillageUserBind =  new HouseVillageUserBind();
        $this->HouseVillageUserService =  new HouseVillageUserService();
        $this->UserMoneyList =  new UserMoneyList();
        $this->UserService =  new UserService();
        $this->HouseNewPayOrder = new HouseNewPayOrder();
        $this->UserSet =  new UserSet();
        $this->User =  new User();
        $this->HouseVillageUserVacancy = new HouseVillageUserVacancy();
        $this->HouseVillageService=new HouseVillageService();
        $this->HouseNewCashierService = new HouseNewCashierService();
        $this->HouseVillage = new HouseVillage();
        $this->HouseVillageParkingPosition = new HouseVillageParkingPosition();
        $this->HouseNewChargeProject = new HouseNewChargeProject();
        $this->HouseNewPayOrderSummary = new HouseNewPayOrderSummary();
        $this->Dompdf = new Dompdf();
        $this->HousePropertyService = new HousePropertyService();
        $this->PlatOrder = new PlatOrder();
    }

    /**
     * 获取userbind信息
     * @author: liukezhu
     * @date : 2021/11/17
     * @param $pigcms_id
     * @param bool $field
     * @return array
     */
    public function getUserBind($pigcms_id,$field=true){
        $where[] = ['pigcms_id','=',$pigcms_id];
        $data=$this->HouseVillageUserBind->getOne($where,$field);
        return $data ? $data->toArray() : [];
    }

    /**
     *获取预存类型
     * @author: liukezhu
     * @date : 2021/11/17
     * @return array
     */
    public function getType(){
        $charge_type=$this->HouseNewChargeService->charge_type;
        $charge_img=[
            'water' => '/static/images/storage/shufei.png',
            'electric' => '/static/images/storage/dianfei.png',
            'gas' => '/static/images/storage/rangqifei.png',
        ];
        $type=[];
        foreach ($charge_type as $k=>$v){
            if(in_array($k,$this->charge_type)){
                $type[]=[
                    'type'=>$k,
                    'value'=>$v,
                    'img'=>cfg('site_url').$charge_img[$k]
                ];
            }
        }
        return $type;
    }

    /**
     * 预存记录
     * @author: liukezhu
     * @date : 2021/11/17
     * @param $where
     * @param bool $field
     * @param int $page
     * @param int $limit
     * @param string $order
     * @return array
     */
    public function getRecord($where,$field=true,$page=0,$limit=10,$order='order_id DESC'){
        $list = $this->UserRechargeOrder->getList($where,$field,$order,$page,$limit);
        if($list){
            foreach ($list as &$v){
                if(isset($v['pay_time']) && !empty($v['pay_time'])){
                    $v['pay_time']=date('Y-m-d H:i:s',$v['pay_time']);
                }
                if(isset($v['label']) && !empty($v['label'])){
                    $label=explode('_',$v['label']);
                    $v['label']=$this->HouseNewChargeService->charge_type[$label[1]];
                }
                if(isset($v['money']) && !empty($v['money'])){
                    $v['money']=$v['money'].'元';
                }
            }
            unset($v);
        }
        $count = $this->UserRechargeOrder->getCount($where);
        $data['list'] = $list;
        $data['total_limit'] = $limit;
        $data['count'] = $count;
        return $data;
    }

    /**
     * 获取预存
     * @author: liukezhu
     * @date : 2021/11/17
     * @param $pigcms_id
     * @param $uid
     * @param $type
     * @param int $village_id
     * @return array
     * @throws \think\Exception
     */
    public function getStorage($pigcms_id,$uid,$type,$village_id=0){
        if(empty($type) || !in_array($type,$this->charge_type)){
            throw new \think\Exception("预存类型不存在");
        }
        $where[] = ['uid','=',$uid];
        $user=$this->UserService->getUserOne($where,'uid,now_money');
        if($user){
            $user=$user->toArray();
        }
        if(empty($user)){
            throw new \think\Exception("【平台】该用户不存在");
        }
        $user_bind = $this->getUserBind($pigcms_id,'name');
        if(empty($user_bind)){
            throw new \think\Exception("【社区】该用户未入住");
        }
        $where=[];
        $where[] = ['uid','=',$uid];
        $user_set_filed=$this->getUserSetFiled($type);
        $user_set=$this->UserSet->getOne($where,$user_set_filed);
        $is_automat_pay=0;
        if($user_set && intval($user_set[$user_set_filed]) == 1){
            $is_automat_pay=1;
        }
        $url=cfg('site_url').'/wap.php?g=Wap&c=My&a=recharge&label=village_'.$type.'_'.$village_id.'_'.$pigcms_id;
        $data=[
            'user_money'=>$user['now_money'],
            'user_name'=>$user_bind['name'],
            'storage_type'=>$this->HouseNewChargeService->charge_type[$type],
            'type'=>$type,
            'is_automat_pay'=> $is_automat_pay,
            'url'=>$url
        ];
        return $data;
    }


    /**
     * 获取字段
     * @author: liukezhu
     * @date : 2021/11/25
     * @param $type
     * @param int $s
     * @return mixed|string
     * @throws \think\Exception
     */
    public function getUserSetFiled($type,$s=0){
        if(!isset($this->usr_set[$type]) || empty($this->usr_set[$type])){
            if($s == 1){
                return '';
            }else{
                throw new \think\Exception("参数不合法");
            }

        }
        return $this->usr_set[$type];
    }


    /**
     * 预存详情
     * @author: liukezhu
     * @date : 2021/11/17
     * @param $order_id
     * @param $village_id
     * @param $pigcms_id
     * @param $uid
     * @return mixed
     * @throws \think\Exception
     */
    public function getStorageDetails($order_id,$village_id,$pigcms_id,$uid){
        $where[] = ['order_id','=',$order_id];
        $where[] = ['uid','=',$uid];
        $where[] = ['business_type','=',2];
        $where[] = ['business_id','=',$village_id];
        $field='order_id,orderid as order_no,money,pay_time,label,paid';
        $data = $this->UserRechargeOrder->getOne($where,$field);
        if(empty($data)){
            throw new \think\Exception("订单不存在");
        }
        $user_bind = $this->getUserBind($pigcms_id,'name');
        if(empty($user_bind)){
            throw new \think\Exception("【社区】该用户未入住");
        }
        $data['pay_time']=date('Y-m-d H:i:s',$data['pay_time']);
        $data['user_name']=$user_bind['name'];
        $storage_type='';
        if(!empty($data['label'])){
            $label=explode('_',$data['label']);
            if(is_array($label)){
                $storage_type=$this->HouseNewChargeService->charge_type[$label[1]];
            }
        }
        $data['storage_type']=$storage_type;
        if(intval($data['paid']) == 1){
            $data['paid']=1;
        }else{
            $data['paid']=0;
        }
        unset($data['label']);
        return $data;
    }


    /**
     *  取消、开通自动扣款
     * @author: liukezhu
     * @date : 2021/11/25
     * @param $uid
     * @param $pigcms_id
     * @param $type
     * @param $storage_type
     * @return array
     * @throws \think\Exception
     */
    public function userSet($uid,$pigcms_id,$type,$storage_type){
        $time=time();
        $user_bind = $this->getUserBind($pigcms_id,'phone');
        if(empty($user_bind)){
            throw new \think\Exception("【社区】该用户未入住");
        }
        $where[] = ['uid','=',$uid];
        $user_set_filed=$this->getUserSetFiled($storage_type);
        $user_set=$this->UserSet->getOne($where,'set_id,'.$user_set_filed);
        if(!in_array($type,[0,1])){
            return ['error'=>false,'msg'=>'非法参数'];
        }
        if(!$user_set){
            $data=[
                'uid'=>$uid,
                'phone'=>$user_bind['phone'],
                $user_set_filed=>$type,
                'set_time'=>$time
            ];
            $rr=$this->UserSet->addOne($data);
        }
        else{
            if($type == 1){
                if(intval($user_set[$user_set_filed]) == 1){
                    return ['error'=>false,'msg'=>'您已开通'.$this->HouseNewChargeService->charge_type[$storage_type].'自动扣款，无须重复操作'];
                }
            }
            else{
                if(intval($user_set[$user_set_filed]) == 0){
                    return ['error'=>false,'msg'=>'您已取消'.$this->HouseNewChargeService->charge_type[$storage_type].'自动扣款，无须重复操作'];
                }
            }
            $data=[
                $user_set_filed=>$type,
                'phone'=>$user_bind['phone'],
                'set_time'=>$time
            ];
            $where=[];
            $where[] = ['set_id','=',$user_set['set_id']];
            $where[] = ['uid','=',$uid];
            $rr=$this->UserSet->editFind($where,$data);
        }
        if(!$rr){
            return ['error'=>false,'msg'=>'操作失败','is_automat_pay'=>$type];
        }else{
            return ['error'=>true,'msg'=>'操作成功','is_automat_pay'=>$type];
        }

    }


    function subText($text, $length)
    {
        if (mb_strlen($text, 'utf8') > $length) {
            return mb_substr($text, 0, $length, 'utf8') . '......';
        } else {
            return $text;
        }
    }

    /**
     * 缴费账单打印
     * @author: liukezhu
     * @date : 2021/11/24
     * @param $pigcms_id
     * @param $order_id
     * @return array
     * @throws \think\Exception
     */
    public function printPayOrder($pigcms_id,$order_id){
        $time=time();
        $number = '';
        $orderInfo['number'] ='无';
        $where[] = ['order_id', '=', $order_id];
        $where[] = ['pigcms_id', '=', $pigcms_id];
        $orderInfo = $this->HouseNewPayOrder->get_one($where);
        if (empty($orderInfo)) {
            throw new \think\Exception("订单信息不存在！");
        }
        if(intval($orderInfo['is_paid']) != 1){
            throw new \think\Exception("该订单暂不支持打印！");
        }
        $projectinfo=$this->HouseNewChargeProject->getOne(['id' => $orderInfo['project_id']],'name');
        $user_info = $this->HouseVillageUserBind->getOne(['pigcms_id' => $pigcms_id],'village_id,name,phone,usernum,bind_number');
        if(!$user_info){
            throw new \think\Exception("该用户未入住");
        }
        $file_url='/static/pay_order/';

        $dirName=rtrim($_SERVER['DOCUMENT_ROOT'],'/').$file_url;
        if(!file_exists($dirName)){
            mkdir($dirName, 0777, true);
        }
        $file_name=$user_info['village_id'].'_'.$order_id.'.pdf';
        $db_file = $dirName.$file_name;
        if(file_exists($db_file)){
            return ['error'=>true,'url'=>cfg('site_url').$file_url.$file_name];
        }
        $village_info = $this->HouseVillage->getOne($user_info['village_id'], 'village_name');
        if(!$village_info){
            throw new \think\Exception("小区不存在");
        }
        if (in_array($orderInfo['order_type'],['water','electric','gas'])){
            $orderInfo['number'] = round($orderInfo["total_money"] / $orderInfo["unit_price"], 2);
        }
        if (!empty($orderInfo['room_id'])) {
            $room = $this->HouseVillageUserVacancy->getLists(['pigcms_id' => $orderInfo['room_id']]);
            if (!empty($room)) {
                $room = $room->toArray();
                if (!empty($room)) {
                    $room1 = $room[0];
                    $number=$this->HouseVillageService->word_replce_msg(array('single_name'=>$room1['single_name'],'floor_name'=>$room1['floor_name'],'layer'=>$room1['layer_name'],'room'=>$room1['room']),$user_info['village_id']);
                    if ($orderInfo['order_type']=='property'&&!empty($room1['housesize'])){
                        $orderInfo['number']=$room1['housesize'].'(房屋面积)';
                    }
                }
            }
        }
        elseif (!empty($orderInfo['position_id'])) {
            $position_num = $this->HouseVillageParkingPosition->getLists(['position_id' => $orderInfo['position_id']], 'pp.position_num,pg.garage_num', 0);
            if (!empty($position_num)) {
                $position_num = $position_num->toArray();
                if (!empty($position_num)) {
                    $position_num1 = $position_num[0];
                    if (empty($position_num1['garage_num'])) {
                        $position_num1['garage_num'] = '临时车库';
                    }
                    $number = $position_num1['garage_num'] . $position_num1['position_num'];
                }
            }
        }
        if (!empty($projectinfo)) {
            $orderInfo['order_name'] = $projectinfo['name'];
        }
        $order_data=[
            'title'=>'已缴账单',//模板标题
            'print_time'=>date('Y-m-d H:i:s',$time), //打印日期
            'village_name'=>$village_info['village_name'], //小区名称
            'room_num'=>$number,//房号
            'username'=> $user_info['name'], //编号
            'phone'=>$user_info['phone'], //住户手机号
            'totalMoney'=>'￥' . $orderInfo['total_money'] . '（人民币大写：' . cny($orderInfo['total_money']) . '）', //合计
            'pay_time'=>date('Y-m-d H:i:s', $orderInfo['pay_time']),//	收款日期
            'payee'=>$orderInfo['role_name'], //收款人
            'payer'=>$orderInfo['pay_bind_name'],//住户姓名
            'order_name'=>$orderInfo['order_name'], //收费项目
            'price'=>$orderInfo['unit_price'], //单价
            'service_cycle'=>$orderInfo['service_month_num'],//缴费周期
            'number'=>$orderInfo['number'],//数量
            'money'=>$orderInfo["total_money"], //应收金额
            'discount'=>$orderInfo['diy_content'],//优惠
            'real_money'=>$orderInfo['pay_money']-$orderInfo['refund_money'],//实收金额
            'remarks'=>$this->subText($orderInfo['remark'],30),//备注
            'pay_type_name'=>$orderInfo['pay_type'],//收款方式
            'start_time'=>date('Y-m-d', $orderInfo['service_start_time']),//起始日期
            'end_time'=>date('Y-m-d', $orderInfo['service_end_time']),//终止日期
            'case'=>cny($orderInfo['pay_money']),
            'last_ammeter'=>$orderInfo['last_ammeter'],
            'now_ammeter'=>$orderInfo['now_ammeter'],
        ];
        if (empty($user_info['bind_number'])){
            $order_data['usernum'] = $user_info['usernum'];
        }
        else{
            $order_data['usernum'] = $user_info['bind_number'];
        }
        $field_head=[
            'username'=>'编号',
            'village_name'=>'小区',
            'room_num'=>'房号',
            'payer'=>'住户姓名',
            'phone'=>'住户手机号',
            'totalMoney'=>'合计'
        ];
        $field_body=[
            'room_num'=>'房号',
            'order_name'=>'收费项目',
            'service_cycle'=>'缴费周期',
            'number'=>'数量',
            'price'=>'单价',
            'money'=>'应收金额',
            'discount'=>'优惠',
            'real_money'=>'实收金额',
//            'start_time'=>'起始日期',
//            'end_time'=>'终止日期',
            'last_ammeter'=>'起度',
            'now_ammeter'=>'止度',
            'remarks'=>'备注',
            'pay_time'=>'缴费日期'
        ];
        $field_foot=[
            'print_time'=>'打印日期',
            'pay_time'=>'收款日期',
            'payee'=>'收款方'
        ];

        $html='<html lang="zh-cn"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"/><style>body{font-family:simsun} .div_{display: inline-block;margin: 20px 0;width: 100%} .head{display: inline-block;width: 30%;padding: 5px}  .th_1{min-width: 68px;} .th_2{display: inline-block;} .foot{display: inline-block;width: 30%;padding: 5px}  table,table tr th, table tr td { border:1px solid #e8e8e8; }  .font_1{padding: 5px;}  .font_s{
font-size: 13px
} .div_head{display: block;width: 200px;margin: auto;} .tl_center{display: block;text-align: center;} .td_word{word-wrap:break-word;display: table-cell;} .td_room_num{max-width:150px;} .td_order_name{max-width:80px;} .td_remarks{max-width:80px;} .span_w{max-width: 150px;word-wrap:break-word;}</style></head>';

        $table='<div class="div_head"><h3>'.$order_data['title'].'</h3></div>';
        //todo 头部
        $table_head='';
        foreach ($field_head as $k=>$v){
            $class='';
            if(in_array($k,['room_num'])){
                $class=' span_w ';
            }
            $table_head.='<span class="head"><span>'.$v.'：</span><span class="font_s '.$class.'">'.$order_data[$k].'</span></span>';
        }
        $table.='<div class="div_">'.$table_head.'</div>';

        //todo body
        $table_str=$table_sth='';
        foreach ($field_body as $k=>$v){
            $class='';
            if(in_array($k,['room_num','order_name','remarks'])){
                $class='class="td_word td_'.$k.'"';
            }
            $table_str.='<th class="th_1 font_1">'.$v.'</th>';
            $table_sth.='<td '.$class.'><span class="th_2 font_1 font_s tl_center">'.$order_data[$k].'</span></td>';
        }
        $table.='<table border="1" cellspacing="0" cellpadding="0"><tbody><tr>'.$table_str.'</tr><tr>'.$table_sth.'</tr></tbody></table>';

        //todo 底部
        $table_foot='';
        foreach ($field_foot as $k=>$v){
            $table_foot.='<span class="foot"><span>'.$v.'：</span><span class="font_s">'.$order_data[$k].'</span></span>';
        }
        $table.='<div class="div_">'.$table_foot.'</div>';
        $str=$html.$table.'</html>';
        $this->Dompdf->loadHtml($str);
        $this->Dompdf->setPaper('A4', 'landscape');
        $this->Dompdf->render();
        if(!file_exists($db_file)){
             file_put_contents($db_file, $this->Dompdf->output());
        }
        return ['error'=>true,'url'=>cfg('site_url').$file_url.$file_name];
    }

    /**
     * 充值账单打印
     * @author: liukezhu
     * @date : 2021/11/24
     * @param $uid
     * @param $order_id
     * @return array
     * @throws \think\Exception
     */
    public function printRechargeOrder($uid,$order_id){
        $time=time();
        $number = '';
        $orderInfo['number'] ='无';
        $where[] = ['order_id', '=', $order_id];
        $where[] = ['uid', '=', $uid];
        $orderInfo = $this->UserRechargeOrder->getOne($where);
        if (empty($orderInfo)) {
            throw new \think\Exception("订单信息不存在！");
        }
        if(intval($orderInfo['paid']) != 1){
            throw new \think\Exception("该订单暂不支持打印！");
        }
        $user_info = $this->HouseVillageUserBind->getOne(['pigcms_id' => $orderInfo['bind_id']],'village_id,name,phone,usernum,bind_number,vacancy_id');
        if(!$user_info){
            throw new \think\Exception("该用户未入住");
        }
        $file_url='/static/recharge_order/';
        $dirName=rtrim($_SERVER['DOCUMENT_ROOT'],'/').$file_url;
        if(!file_exists($dirName)){
            mkdir($dirName, 0777, true);
        }
        $file_name=$user_info['village_id'].'_'.$order_id.'.pdf';
        $db_file = $dirName.$file_name;
        if(file_exists($db_file)){
            return ['error'=>true,'url'=>cfg('site_url').$file_url.$file_name];
        }
        $village_info = $this->HouseVillage->getOne($user_info['village_id'], 'village_name,property_id');
        if(!$village_info){
            throw new \think\Exception("小区不存在");
        }
        $payee='';
        $property_info=$this->HousePropertyService->getFind(['id'=>$village_info['property_id']],'property_name');
        if($property_info){
            $payee=$property_info['property_name'];
        }
        if (!empty($user_info['vacancy_id'])) {
            $room = $this->HouseVillageUserVacancy->getLists(['pigcms_id' => $user_info['vacancy_id']]);
            if (!empty($room)) {
                $room = $room->toArray();
                if (!empty($room)) {
                    $room1 = $room[0];
                    $number=$this->HouseVillageService->word_replce_msg(array('single_name'=>$room1['single_name'],'floor_name'=>$room1['floor_name'],'layer'=>$room1['layer_name'],'room'=>$room1['room']),$user_info['village_id']);
                }
            }
        }
        $label=explode('_',$orderInfo['label']);
        $order_data=[
            'title'=>'预存账单',//模板标题
            'username'=> $orderInfo['orderid'], //订单号
            'village_name'=>$village_info['village_name'], //小区名称
            'room_num'=>$number,//房号
            'payer'=>$user_info['name'],//住户姓名
            'phone'=>$user_info['phone'], //住户手机号
            'totalMoney'=>'￥' . $orderInfo['money'] . '（人民币大写：' . cny($orderInfo['money']) . '）', //合计
            'real_money'=> $orderInfo['money'],
            'storage_type'=>$this->HouseNewChargeService->charge_type[$label[1]],
            'pay_time'=>date('Y-m-d H:i:s', $orderInfo['pay_time']),//	预存时间
            'print_time'=>date('Y-m-d H:i:s',$time), //打印日期
            'payee'=>$payee, //收款方
        ];
        if (empty($user_info['bind_number'])){
            $order_data['usernum'] = $user_info['usernum'];
        }
        else{
            $order_data['usernum'] = $user_info['bind_number'];
        }
        $field_head=[
            'username'=>'订单号',
            'village_name'=>'小区',
            'room_num'=>'房号',
            'payer'=>'住户姓名',
            'phone'=>'住户手机号',
            'totalMoney'=>'合计'
        ];
        $field_body=[
            'room_num'=>'房号',
            'storage_type'=>'预存类型',
            'real_money'=>'缴费金额',
            'pay_time'=>'预存时间',
        ];
        $field_foot=[
            'print_time'=>'打印日期',
            'pay_time'=>'收款日期',
            'payee'=>'收款方'
        ];

        $html='<html lang="zh-cn"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"/><style>body{font-family:simsun} .div_{display: inline-block;margin: 20px 0;width: 100%} .head{display: inline-block;margin-right: 80px}  .th_1{width: 30%} .th_2{display: inline-block;} .foot{display: inline-block;width: 29%;padding: 5px}  table,table tr th, table tr td { border:1px solid #e8e8e8;}  .font_1{padding: 5px;}  .font_s{
font-size: 13px
} .div_head{display: block;width: 200px;margin: auto;} .tl_center{display: block;text-align: center;} table { width: 100%; table-layout: fixed; }</style></head>';

        $table='<div class="div_head"><h3>'.$order_data['title'].'</h3></div>';
        //todo 头部
        $table_head='';
        foreach ($field_head as $k=>$v){
            $table_head.='<span class="head"><span>'.$v.'：</span><span>'.$order_data[$k].'</span></span>';
        }
        $table.='<div class="div_">'.$table_head.'</div>';

        //todo body
        $table_str=$table_sth='';
        foreach ($field_body as $k=>$v){
            $table_str.='<th class="th_1 font_1">'.$v.'</th>';
            $table_sth.='<td align="center"><span style="" class="th_2 font_1 font_s tl_center">'.$order_data[$k].'</span></td>';
        }
        $table.='<table border="1" cellspacing="0" cellpadding="0"><tbody><tr>'.$table_str.'</tr><tr>'.$table_sth.'</tr></tbody></table>';

        //todo 底部
        $table_foot='';
        foreach ($field_foot as $k=>$v){
            $table_foot.='<span class="foot"><span>'.$v.'：</span><span class="font_s">'.$order_data[$k].'</span></span>';
        }
        $table.='<div class="div_">'.$table_foot.'</div>';
        $str=$html.$table.'</html>';
        $this->Dompdf->loadHtml($str);
        $this->Dompdf->setPaper('A4', 'landscape');
        $this->Dompdf->render();
        if(!file_exists($db_file)){
            file_put_contents($db_file, $this->Dompdf->output());
        }
        return ['error'=>true,'url'=>cfg('site_url').$file_url.$file_name];
    }


    /**
     *获取用户列表
     * @author: liukezhu
     * @date : 2021/11/18
     * @param $where
     * @param $field
     * @param $order
     * @param $page
     * @param $limit
     * @return mixed
     */
    public function getUserList($where,$field,$order,$page,$limit){
        $group='ub.uid';
        $list=$this->HouseVillageUserBind->getGroupUserList($where,$field,$group,$order,$page,$limit);
        if(!empty($list)){
            $list=$list->toArray();
        }
        $count=$this->HouseVillageUserBind->getGroupUserCount($where,$group);
        $data['list'] = $list;
        $data['total_limit'] = $limit;
        $data['count'] = $count;
        return $data;
    }


    /**
     * 获取用户数据
     * @author: liukezhu
     * @date : 2021/11/23
     * @param $where
     * @param $field
     * @param int $type
     * @return array
     * @throws \think\Exception
     */
    public function getUser($where,$field,$type=0){
        $data= $this->HouseVillageUserBind->getUserBindInfo($where,$field);
        if(!$data){
            if($type == 1){
                return [];
            }else{
                throw new \think\Exception("用户不存在");
            }
        }else{
            return $data;
        }
    }


    /**
     * 余额变动
     * @author: liukezhu
     * @date : 2021/11/23
     * @param $pigcms_id user_bind 主键id
     * @param $status    1:增加 2:减少
     * @param string $price
     * @param $system_remarks  系统备注
     * @param $user_remarks  用户备注
     * @param int $order_id 订单id
     * @return array
     */
    public function userBalanceChange($pigcms_id,$status,$price='0',$system_remarks,$user_remarks,$order_id=0){
        $time=time();
        $result=false;
        $is_automat_pay=false;
        $order=[];
        Db::startTrans();
        try {
            $where[]=['hvb.pigcms_id', '=',$pigcms_id];
            $where[]=['hvb.status', '=', 1];
            $field='hvb.pigcms_id,hvb.name,hvb.phone,hvb.village_id,u.now_money,u.uid';
            if(!is_numeric($price) || empty($price)){
                return ['error'=>false,'msg'=>'请选择余额'];
            }
            $user = (new StorageService())->getUser($where,$field,1);
            if(empty($user)){
                return ['error'=>false,'msg'=>'用户不存在'];
            }
            if(intval($order_id) > 0){
                $where=[];
                $where[]=['order_id', '=', $order_id];
                $order=$this->HouseNewPayOrder->get_one($where);
                if(!empty($order)){
                    $order=$order->toArray();
                }
                if(empty($order)){
                    fdump_api(['订单不存在'.__LINE__,$pigcms_id,$status,$price,$system_remarks,$user_remarks,$order_id,$order],'storage/error_log',1);
                    return ['error'=>false,'msg'=>'订单不存在'];
                }

                if($order['order_type'] == 'property'){
                    fdump_api(['属于物业费缴费'.__LINE__,$pigcms_id,$status,$price,$system_remarks,$user_remarks,$order_id,$order],'storage/error_log',1);
                    $is_automat_pay=true;
                }
                else{
                    $where=[];
                    $where[] = ['uid','=',$user['uid']];
                    $user_set_filed=$this->getUserSetFiled($order['order_type'],1);
                    if(empty($user_set_filed)){
                        fdump_api(['自动扣款类型不存在'.__LINE__,$pigcms_id,$status,$price,$system_remarks,$user_remarks,$order_id,$order,$user_set_filed],'storage/error_log',1);
                        return ['error'=>false,'msg'=>'自动扣款类型不存在'];
                    }
                    $user_set=$this->UserSet->getOne($where,$user_set_filed);
                    if($user_set && (intval($user_set[$user_set_filed]) == 1)){
                        $is_automat_pay=true;
                    }
                    else{
                        fdump_api(['用户'.$this->HouseNewChargeService->charge_type[$order['order_type']].'暂未开启自动扣款'.__LINE__,$pigcms_id,$status,$price,$system_remarks,$user_remarks,$order_id,$user_set],'storage/error_log',1);
                        return ['error'=>false,'msg'=>'用户'.$this->HouseNewChargeService->charge_type[$order['order_type']].'暂未开启自动扣款'];
                    }
                }
            }
            $data=[
                'order_no'=>date('YmdHis',$time).createRandomStr(8,true),
                'village_id'=>$user['village_id'],
                'uid'=>$user['uid'],
                'time'=>$time,
                'system_remarks'=>$system_remarks,
                'ip'=>Request::ip(),
                'desc'=>$user_remarks,
                'ask'=>20,
                'current_money'=>$user['now_money'],
                'type'=>$status,
                'withdraw_id'=>0,
                'ask_id'=>0
            ];
            if($status == 1){
                $user_price=$user['now_money'] + $price;
                $data['money']=$price;
            }
            elseif ($status == 2){
                $user_price=$user['now_money'] - $price;
                if($user_price < 0){
                    fdump_api(['用户余额不足'.__LINE__,$pigcms_id,$status,$price,$system_remarks,$user_remarks,$order_id,$user,$user_price],'storage/error_log',1);
                    return ['error'=>false,'msg'=>'该用户余额不足'];
                }
                $data['money']='-'.$price;
            }
            else{
                fdump_api(['参数不存在'.__LINE__,$pigcms_id,$status,$price,$system_remarks,$user_remarks,$order_id],'storage/error_log',1);
                return ['error'=>false,'msg'=>'参数不存在'];
            }
            $data['after_price']=$user_price;
            $where=[];
            $where[]=['uid', '=', $user['uid']];
            $user_data=[
                'now_money'=>$user_price
            ];
            $this->UserMoneyList->addData($data);
            $this->User->editFind($where,$user_data);
            if($is_automat_pay){
                $PayOrder=[
                    'is_paid'=>1,
                    'pay_time'=>$time,
                    'pay_type'=>4,
                    'pay_money'=>$price,
                    'pay_bind_id'=>$user['pigcms_id'],
                    'pay_bind_name'=>$user['name'],
                    'pay_bind_phone'=>$user['phone'],
                ];
                if(intval($order_id) > 0 && !empty($order) && $order['order_type'] == 'property'){
                    $PayOrder['is_service_time']=1;
                }else{
                    $PayOrder['is_service_time']=0;
                }
                $result=self::orderSummary($order,$PayOrder);
            }
            else{
                $result=true;
            }
            Db::commit();
        } catch (\Exception $e) {
            fdump_api(['error-----'.__LINE__,$pigcms_id,$status,$price='0',$system_remarks,$user_remarks,$order_id,$e->getMessage()],'storage/error_log',1);
            Db::rollback();
            return ['error'=>false,'msg'=>$e->getMessage()];
        }
        fdump_api(['用户操作成功'.__LINE__,$pigcms_id,$status,$price,$system_remarks,$user_remarks,$order_id,$result,$is_automat_pay],'storage/succ_log',1);
        if($result && $is_automat_pay){
            return ['error'=>true,'msg'=>'该账单生成后，自动扣款成功'];
        }else{
            return ['error'=>true,'msg'=>'操作成功'];
        }

    }

    //todo 自动扣款成功 生成支付账单
    private function orderSummary($order,$PayOrder){
        $is_service_time=$PayOrder['is_service_time'];
        unset($PayOrder['is_service_time']);
        $order_summary=[
            'uid'=>$order['uid'],
            'pay_uid'=>$order['uid'],
            'property_id'=>$order['property_id'],
            'pigcms_id'=>$order['pigcms_id'],
            'pay_bind_id'=>$PayOrder['pay_bind_id'],
            'room_id'=>$order['room_id'],
            'village_id'=>$order['village_id'],
            'total_money'=>$order['total_money'],
            'pay_money'=>$PayOrder['pay_money'],
            'is_paid'=>$PayOrder['is_paid'],
            'pay_time'=>$PayOrder['pay_time'],
            'is_online'=>1,
            'pay_type'=>$PayOrder['pay_type'],
            'order_no'=>build_real_orderid($order['uid']),
        ];
        $summary_id=$this->HouseNewPayOrderSummary->addOne($order_summary);
        if(!$summary_id){
            return false;
        }
        $plat_order=[
            'orderid'=>'',
            'business_type'=>'village_new_pay',
            'business_id'=>$summary_id,
            'order_name'=>$this->HouseNewChargeService->charge_type[$order['order_type']],
            'uid'=>$order['uid'],
            'total_money'=>$PayOrder['pay_money'],
            'system_balance'=>$PayOrder['pay_money'],
            'pay_time'=>$PayOrder['pay_time'],
            'pay_type'=>'',
            'paid'=>1
        ];
        $plat_order_id=$this->PlatOrder->add_order($plat_order);
        $PayOrder['summary_id']=$summary_id;
        $where=[];
        $where[]=['order_id', '=', $order['order_id']];
        $where[]=['is_paid', '=', 2];
        $rr= $this->HouseNewPayOrder->saveOne($where,$PayOrder);
        if($is_service_time == 1){
            $tt=(new NewPayService())->offlineAfterPay($summary_id,0);
            fdump_api(['is_service_time---'.__LINE__,$tt],'storage/2error_log',1);
        }
        $tmp_order = [];
        $tmp_order['plat_order_id'] = $plat_order_id;
        $tmp_order['score_used_count'] = 0;
        $tmp_order['score_can_get'] =  0;
        $tmp_order['order_id'] = $summary_id;
        $tmp_order['is_own'] = 0;
        $tmp_order['payment_money'] = 0;
        $tmp_order['score_deducte'] = 0;
        $tmp_order['balance_pay'] = $PayOrder['pay_money'];
        $tmp_order['desc'] = '社区缴费';
        $order_info = array_merge($tmp_order,$order);
        $order_info['money'] = $PayOrder['pay_money'];
        $order_info['order_type'] = 'village_new_pay';
        fdump_api(['is_service_time---'.__LINE__,$order_info,$tmp_order,$order],'storage/3error_log',1);
        invoke_cms_model('SystemBill/bill_method',['type'=>5,'order_info'=>$order_info,'is_fenzhang'=>0,'is_new_charge'=>1]);
        return $rr;
    }

    /**
     *余额记录
     * @author: liukezhu
     * @date : 2021/11/22
     * @param $where
     * @param bool $field
     * @param int $page
     * @param int $limit
     * @param string $order
     * @return mixed
     */
    public function getUerBalanceRecord($where,$field=true,$page=0,$limit=10,$order='pigcms_id DESC'){
        $list = $this->UserMoneyList->getList($where,$field,$order,$page,$limit);
        if($list){
            foreach ($list as &$v){
                if(isset($v['add_time']) && !empty($v['add_time'])){
                    $v['add_time']=date('Y-m-d H:i:s',$v['add_time']);
                }
                if(isset($v['money']) && $v['money'] > 0){
                    $v['money']='+'.$v['money'];
                }
            }
            unset($v);
        }
        $count = $this->UserMoneyList->getCount($where);
        $data['list'] = $list;
        $data['total_limit'] = $limit;
        $data['count'] = $count;
        return $data;
    }

    
    /**
     * 消费记录
     * @author: liukezhu
     * @date : 2022/2/9
     * @param $village_id
     * @param $uid
     * @param int $page
     * @param int $limit
     * @return mixed
     */
    public function getOrderRecord($village_id,$uid,$page=0,$limit=10){
        $charge_type=$this->HouseNewChargeService->charge_type;
        $where[] = ['o.is_discard', '=', 1];
        $where[] = ['o.is_refund', '=', 1];
        $where[] = ['o.village_id', '=', $village_id];
        $where[] = ['o.uid', '=', $uid];
        $where[] = ['o.order_type', 'in',['water','electric','gas']];
        $field='o.order_id,o.pigcms_id,p.name as project_name,o.order_type,o.add_time,r.unit_price,r.rate,r.start_ammeter,r.last_ammeter,u.now_money,o.total_money,o.pay_money,r.note,r.work_name as realname,o.is_paid,o.pay_time';
        $list = $this->HouseNewPayOrder->getLists($where, $field,$page,$limit);
        $count=0;
        if($list){
            foreach ($list as &$v){
                $v['order_type']=$charge_type[$v['order_type']];
                $v['add_time']=date('Y-m-d H:i:s',$v['add_time']);
            }
            unset($v);
            $count = $this->HouseNewPayOrder->getCounts($where);
        }
        $data['list'] = $list;
        $data['total_limit'] = $limit;
        $data['count'] = $count;
        return $data;
    }


    /**
     * 一键催缴
     * @author: liukezhu
     * @date : 2021/11/22
     * @param $village_id
     * @param $order_id
     * @return bool
     */
    public function sendMessage($village_id,$order_id){
        $where[] = ['o.is_discard', '=', 1];
        $where[] = ['o.order_id', '=', $order_id];
        $where[] = ['o.village_id', '=', $village_id];
        $field='o.*,r.layer_num';
        $list = $this->HouseNewPayOrder->get_ones($where,$field)->toArray();
        if($list['pay_money'] < 0){
            return false;
        }
        $room = $this->HouseVillageUserVacancy->getLists(['pigcms_id' => $list['room_id']]);
        $href = get_base_url('pages/houseMeter/NewCollectMoney/liveExpenses?village_id=' . $village_id . '&pigcms_id='.$list['pigcms_id']);
        $address='--';
        if($room){
            $room=$room->toArray();
            if($room){
                $room=$room[0];
            }
            $address =$this->HouseVillageService->word_replce_msg(array('single_name'=>$room['single_name'],'floor_name'=>$room['floor_name'],'layer'=>$room['layer_name'],'room'=>$room['room']),$village_id);
        }
        $village_name= $this->HouseVillage->getOne($village_id,'village_name');
        if($village_name){
            $village_name=$village_name['village_name'];
        }else{
            $village_name='--';
        }
        $this->HouseNewCashierService->sendCashierMessage($list['uid'],$href,$address,$village_name,$list['total_money']);
        return true;
    }


    //todo 组装当前操作账号数据
    public function getRoleData($uid,$login_role,$adminUser){
        $system_remarks='角色ID：'.$login_role.' ';
        $account='';
        //4:物业普通管理员
        //            [id] => 9
        //            [property_id] => 13
        //            [account] => 13083199169
        //            [realname] => 栗子
        //            [phone] => 13083199169
        //5:小区工作人员
        //            [id] => 37
        //            [village_id] => 50
        //            [account] => 13083199169
        //            [realname] => 梅梅
        //            [phone] => 15695519169
        //6:系统后台登录的小区超级管理员账号
        //7:物业后台登录的小区超级管理员账号
        if(in_array($login_role,[6,7])){
            //系统后台或物业后台登录小区记录小区账号
            $system_remarks.='小区ID：'.$adminUser['village_id'].'名称：'.$adminUser['village_name'];
            $account=$adminUser['village_name'];
        }else{
            //人员账号登录小区
            $system_remarks.='用户ID：'.$uid;
            if(isset($adminUser['account'])){
                $system_remarks.=' account：'.$adminUser['account'];
            }
            if(isset($adminUser['realname'])){
                $system_remarks.=' realname：'.$adminUser['realname'];
            }
            if(isset($adminUser['phone'])){
                $system_remarks.=' phone：'.$adminUser['phone'];
            }
            if(isset($adminUser['realname']) && !empty($adminUser['realname'])){
                $account=$adminUser['realname'];
            }elseif (isset($adminUser['phone']) && !empty($adminUser['phone'])){
                $account=$adminUser['phone'];
            }elseif (isset($adminUser['account']) && !empty($adminUser['account'])){
                $account=$adminUser['account'];
            }
        }
        return ['remarks'=>$system_remarks,'account'=>$account];
    }

}