<?php
/**
 * 商家service
 * Created by subline.
 * Author: hengtingmei
 * Date Time: 2020/5/27 11:58
 */

namespace app\merchant\model\service;
use app\common\model\service\weixin\TemplateNewsService;
use app\merchant\model\db\Merchant as MerchantModel;
use app\merchant\model\service\MerchantScoreListService;
use app\common\model\service\admin_user\AdminUserService;
use app\common\model\service\AreaService;
use token\Token;
use net\IpLocation;
class MerchantService {
    public $merchantModel = null;
    public function __construct()
    {
        $this->merchantModel = new MerchantModel();
    }

    /**
     * 组装前端数据
     * @param $param array 登录信息
     * @return array
     */
    public function formatMerchantUserData($merchantUser){
        if (!$merchantUser) {
            return [];
        }

        $returnArr = [];
        $returnArr['name'] = $merchantUser['name'];
        $returnArr['role'] = [];
        $returnArr['role']['id'] = 'admin';
        $returnArr['role']['name'] = '管理员';
        $returnArr['role']['permissions'][] = [
            'permissionId' => 'system', // 菜单的权限标识
            // 'actions' => null, // 该菜单下的所有按钮集合,可不传
            'actionEntitySet' => [ // 本用户能看见和操作的按钮
                [
                     'action' => 'query',
                     'describe' => '查询',
                     'defaultCheck' => true
                ],
                [
                     'action' => 'add',
                     'describe' => '新增',
                     'defaultCheck' => false
                ],
                [
                     'action' => 'delete',
                     'describe' => '删除',
                     'defaultCheck' => false
                ],
                [
                     'action' => 'edit',
                     'describe' => '修改',
                     'defaultCheck' => false
                ],
                [
                     'action' => 'enable',
                     'describe' => '是否禁用',
                     'defaultCheck' => false
                ],
            ]
        ];
        if(!empty($merchantUser['last_ip'])){
            // $IpLocation = new IpLocation();
            // $last_location = $IpLocation->getlocation($merchantUser['last_ip']);
            // $merchantUser['last']['country'] = mb_convert_encoding($last_location['country'],'UTF-8','GBK');
            // $merchantUser['last']['area'] = mb_convert_encoding($last_location['area'],'UTF-8','GBK');
        }
       
        return $returnArr;
    }

	/**
     * 增加积分
     * @param $orderInfo array 订单信息
     * @param $systemTake float 平台获得金额
     * @param $score float 积分
     * @param $desc string 描述
     * @return array
     */
    public function addSystemScore($orderInfo, $systemTake, $score, $desc){

		$condition['mer_id'] = $orderInfo['mer_id'];
		if($this->merchantModel->where($condition)->inc('system_score',$score)->update()){ 
			$data['mer_id'] = $orderInfo['mer_id'];
	        $data['uid'] = $orderInfo['uid'];
	        $data['money'] = $systemTake;
	        $data['order_id'] = $orderInfo['order_id'];
	        $data['order_type'] = $orderInfo['order_type'];
	        $data['score'] = $score;
	        $data['desc'] = $desc;
	        $data['type'] = 1;// 增加
	        $data['time'] = time();
	       	if (!(new MerchantScoreListService())->add($data)) {
	            return false;
	       	}
		}else{
	        return false;
		}
        return true;
    }

	/**
     * 增加平台采购备用金
     * @param $orderInfo array 订单信息
     * @param $systemTake float 平台获得金额
     * @param $score float 积分
     * @param $desc string 描述
     * @return array
     */
    public function addReserveFund($orderInfo, $money, $desc){
        $condition['mer_id'] = $orderInfo['mer_id'];
        if($this->merchantModel->where($condition)->inc('reserve_fund',$money)->update()){ 
            $data['mer_id'] = $orderInfo['mer_id'];
            $data['uid'] = $orderInfo['uid'];
            $data['money'] = $money;
            $data['order_id'] = $orderInfo['order_id'];
            $data['order_type'] = $orderInfo['order_type'];
            $data['desc'] = $desc;
            $data['type'] = 1;// 增加
            $data['time'] = time();
            if (!(new MerchantReserveFundService())->add($data)) {
	            return false;
	       	}
		}else{
	        return false;
		}
        return true;
    }
    
    /**
     * 增加商家余额
     * @param $merId int 商家id
     * @return array
     */
    public function addMoney($merId, $money) {
        if(empty($merId) || empty($money)){
           return false;
        }

        $where = [
            'mer_id' => $merId
        ];
        
        $result = $this->merchantModel->where($where)->inc('money',$money)->update();
        
        
        return $result; 
    }
    
    
    /**
     * 减少商家余额
     * @param $merId int 商家id
     * @return array
     */
    public function useMoney($merId, $money) {
        if(empty($merId) || empty($money)){
           return false;
        }

        $where = [
            'mer_id' => $merId
        ];
        
        $result = $this->merchantModel->where($where)->dec('money',$money)->update();
        if(!$result) {
            return false;
        }
        
        return $result; 
    }


    /**
     * 入驻成功通知
     * @param $merId int 商家id
     * @return array
     */
    public function registerNotice($merId){

        $where['mer_id'] = $merId;
        $merchant = $this->getOne($where);
        // 商家区域
        $merchantArea = [$merchant['city_id'],$merchant['province_id'],$merchant['area_id']];

        // 管理员列表
        $whereAdmin['openid']=array('<>','');
        $whereAdmin['mer_reg_notice']=1;
        $adminList = (new AdminUserService())->getList($whereAdmin);

        $sendTo = [];
        
        foreach ($adminList as $v) {
            if ($v['level'] == 2 || $v['level'] == 0) {
                $sendTo[] = $v;
            } else if (in_array($v['area_id'], $merchantArea)) {
                $sendTo[] = $v;
            }
        }

        $where = [
           [ 'area_id' , 'in', implode(',',$merchantArea)]
        ];
        $areaList = (new AreaService())->getAreaListByCondition($where);
        $areaList = array_column($areaList, 'area_name', 'area_id');
        $address = '';
        foreach ( $merchantArea as $v) {
            $address .= $areaList[$v] ?? '';
        }

        foreach ($sendTo as $s) {
            $msgDataWx = [
                'wecha_id' => $s['openid'],
                'first' => L_('您有一个新的商家入驻申请'),
                'keyword1' => $merchant['name'],
                'keyword2' => $address,
                'keyword3' => date('Y-m-d H:i:s', $merchant['reg_time']),
                'keyword4' => "{$merchant['account']} {$merchant['phone']}",
                'remark' => L_('请登录PC端系统后台及时查看'),
            ];
            $res = (new TemplateNewsService())->sendTempMsg('OPENTM405733036', $msgDataWx);
        }
    }

	/**
     * 获取商家绑定用户
     * @param $merId int 商家id
     * @return array
     */
    public function getMerchantUserByMerId($merId){
        if(empty($merId)){
            return [];
        }

        $merchantUser = $this->merchantModel->getMerchantUserByMerId($merId);
        if(!$merchantUser) {
            return [];
        }
        
        return $merchantUser->toArray(); 
    }

	/**
     * 根据条件获取其他模块店铺列表
     * @param $merId int 商家id
     * @return array
     */
    public function getMerchantByMerId($merId) {
        if(empty($merId)){
           return [];
        }

        $merchant = $this->merchantModel->getMerchantByMerId($merId);
        if(!$merchant) {
            return [];
        }
        
        return $merchant->toArray(); 
    }

    /**
     * 根据条件获取其数量
     * @param $where array $where
     * @return array
     */
    public function getCount($where) {
        if(empty($where)){
            return false;
        }

        $count = $this->merchantModel->getCount($where);
        if(!$count) {
            return 0;
        }

        return $count;
    }

    /**
     * 更新数据
     * @param $merId int 商家id
     * @return array
     */
    public function updateByMerId($merId, $data) {
        if(empty($merId) || empty($data)){
           return false;
        }

        $where = [
            'mer_id' => $merId
        ];
        $result = $this->merchantModel->where($where)->update($data);
        if(!$result) {
            return false;
        }
        
        return $result; 
    }

    /**
     * 根据条件返回
     * @param $where array 条件
     * @return array
     */
    public function getOne($where){
        $detail = $this->merchantModel->getOne($where);
        // var_dump($this->merchantModel->getLastSql());
        if(!$detail) {
            return [];
        }
        return $detail->toArray();
    }

    /**
     * 根据条件返回多条数据
     * @param $where array 条件
     * @return array
     */
    public function getSome($where, $field = true,$order=true,$page=0,$limit=0){
        $detail = $this->merchantModel->getSome($where,$field,$order,$page,$limit);
        if(!$detail) {
            return [];
        }
        return $detail->toArray();
    }

    /**
     * 添加数据
     * @param $where array 条件
     * @return array
     */
    public function add($data) {
        if( empty($data)){
            return false;
        }

        $result = $this->merchantModel->save($data);
        if(!$result) {
            return false;
        }

        return $this->merchantModel->id;
    }

    /**
     * 增加商家粉丝
     * @param string $openid 
     * @param int $merId  商家id
     * @param int $fromMerchant  类型
     * @return array
     */
    public function saverelation($openid, $merId, $fromMerchant)
    {
        if (empty($openid)) return false;

        if ($relation = (new MerchantUserRelationService())->getOne(array('openid' => $openid, 'mer_id' => $merId))) {
            return false;
        }
        
        $relation = array('openid' => $openid, 'mer_id' => $merId, 'dateline' => time(), 'from_merchant' => $fromMerchant);

        (new MerchantUserRelationService())->add($relation);

        $this->merchantModel->where(array('mer_id' => $merId))->inc('fans_count', 1)->update();
        return true;
    }


    /**
     * 根据条件获取其他模块店铺列表
     * @param $merId int 商家id
     * @return array
     */
    public function getMerchantByMerIds($merIds) {
        if(empty($merIds)){
            return [];
        }

        $merchant = $this->merchantModel->getMerchantByMerIds($merIds);
        if(!$merchant) {
            return [];
        }

        return $merchant->toArray();
    }
}