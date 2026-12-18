<?php
/**
 * 平台订单汇总
 * add by lumin
 */

namespace app\common\model\service\order;

use app\common\model\db\SystemOrder;

class SystemOrderService{
	/**
	 * 创建订单
	 * @param  $business 业务标识
	 * @param  $business_oid 业务订单ID
	 * @param  $uid 用户ID
	 * @return 插入成功后的系统订单ID
	 */
	public function saveOrder($business, $business_oid, $uid, $saveData = []){
		$data = [
			'type' => $business,
			'order_id' => $business_oid,
			'uid' => $uid,
			'paid' => 0,
			'system_status' => $saveData['system_status'] ?? 0,
			'create_time' => time(),
			'is_del' => 0,
			'last_time' => time(),
		];
        $data = array_merge($data,$saveData);
        $res = (new SystemOrder)->add($data);
        $this->sendAppPushMessage($business_oid, $business);
        return $res;
	}


    /**
     * 修改订单信息
     * @param  $business 业务标识
     * @param  $business_oid 业务订单ID
     * @param  $data 更新内容
     * @return true | false
     */
    public function editOrder($business, $business_oid, $data = []){
        if(empty($data)){
            return true;
        }
        $where = [
            'type' => $business,
            'order_id' => $business_oid,
        ];
        $res = (new SystemOrder)->updateThis($where, $data);
        $this->sendAppPushMessage($business_oid, $business);
        return $res;
    }


	/**
	 * 支付订单
	 * @param  $business 业务标识
	 * @param  $business_oid 业务订单ID
	 * @return true | false
	 */
	public function paidOrder($business, $business_oid){
		$where = [
			'type' => $business,
			'order_id' => $business_oid,
		];
		$data = [
			'paid' => 1,
			'system_status' => 0,
			'last_time' => time(),
			'pay_time' => time(),
		];
        $res = (new SystemOrder)->updateThis($where, $data);
        $this->sendAppPushMessage($business_oid, $business);
        return $res;
	}

	/**
	 * 订单发货操作
	 * @param  $business 业务标识
	 * @param  $business_oid 业务订单ID
	 * @return true | false
	 */
	public function sendOrder($business, $business_oid){
		$where = [
			'type' => $business,
			'order_id' => $business_oid,
		];
		$data = [
			'system_status' => 1,
			'last_time' => time(),
		];
        $res = (new SystemOrder)->updateThis($where, $data);
        $this->sendAppPushMessage($business_oid, $business);
        return $res;
	}

	/**
	 * 订单收货操作（或完成操作）
	 * @param  $business 业务标识
	 * @param  $business_oid 业务订单ID
	 * @return true | false
	 */
	public function completeOrder($business, $business_oid){
		$where = [
			'type' => $business,
			'order_id' => $business_oid,
		];
		$data = [
			'system_status' => 2,
			'last_time' => time(),
		];
        $res = (new SystemOrder)->updateThis($where, $data);
        $this->sendAppPushMessage($business_oid, $business);
        return $res;
	}

	/**
	 * 订单评价操作
	 * @param  $business 业务标识
	 * @param  $business_oid 业务订单ID
	 * @return true | false
	 */
	public function commentOrder($business, $business_oid){
		$where = [
			'type' => $business,
			'order_id' => $business_oid,
		];
		$data = [
			'system_status' => 3,
			'last_time' => time(),
		];
        $res = (new SystemOrder)->updateThis($where, $data);
        $this->sendAppPushMessage($business_oid, $business);
        return $res;
	}

	/**
	 * 订单退款操作
	 * @param  $business 业务标识
	 * @param  $business_oid 业务订单ID
	 * @return true | false
	 */
	public function refundOrder($business, $business_oid){
		$where = [
			'type' => $business,
			'order_id' => $business_oid,
		];
		$data = [
			'system_status' => 4,
			'last_time' => time(),
		];
        $res = (new SystemOrder)->updateThis($where, $data);
        $this->sendAppPushMessage($business_oid, $business);
        return $res;
	}

	/**
	 * 订单取消操作
	 * @param  $business 业务标识
	 * @param  $business_oid 业务订单ID
	 * @return true | false
	 */
	public function cancelOrder($business, $business_oid){
		$where = [
			'type' => $business,
			'order_id' => $business_oid,
		];
		$data = [
			'system_status' => 5,
			'last_time' => time(),
		];
        $res = (new SystemOrder)->updateThis($where, $data);
        $this->sendAppPushMessage($business_oid, $business);
        return $res;
	}

    /**
     * 统计某个字段
     * @param  $where array 查询条件
     * @param  $field string 需要统计的字段
     * @author hengtingmei
     * @return string
     */
    public function getTotalByCondition($where, $field){
        $res = (new SystemOrder)->getTotalByCondition($where,$field);
        if(!$res){
            return 0;
        }

        return $res['total'];
    }

    /**
     * 根据字段统计商家排行榜
     * @param  $where array 查询条件
     * @param  $field string 需要统计的字段
     * @author hengtingmei
     * @return string
     */
    public function getMerchantRanking($where, $field, $limit=10){
        $res = (new SystemOrder)->getMerchantRanking($where,$field,$limit);
        if(!$res){
            return [];
        }

        return $res;
    }


    /**
     * 统计订单数量
     * @param  $where
     * @return string
     */
    public function getCount($where){
        return (new SystemOrder)->getCount($where);
    }

    /**
     * 获取一些数据
     * @param  $where
     * @return string
     */
    public function getSome($where = [], $field = true,$order=true,$page=0,$limit=0)
    {
        return (new SystemOrder)->getSome($where, $field, $order, $page, $limit);
    }
    public function sendAppPushMessage($orderId, $type)
    {
        if (in_array($type, ['dining'])) {
            invoke_cms_model('System_order/sendAppPushMessage', ['orderId' => $orderId, 'type' => $type]);
        }
    }
}