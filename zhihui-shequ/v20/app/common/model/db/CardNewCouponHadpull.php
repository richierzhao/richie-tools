<?php
/**
 * 用户领取商家优惠券记录
 * User: lumin
 */

namespace app\common\model\db;

use think\Model;

class CardNewCouponHadpull extends Model
{
    use \app\common\model\db\db_trait\CommonFunc;

    //正常
    const CAN_USE = 0;

    //已使用
    const HAS_USED = 1;

    //不能使用
    const FORBIDDEN_USE = 2;

    //赠送中
    const GIVING_AWAY = 3;


    public function getUserCoupon($where, $field = 'c.*,h.*'){
    	$data = $this->alias('h')
    			->leftJoin('card_new_coupon c', 'h.coupon_id=c.coupon_id')
    			->field($field)
    			->where($where)
    			->order('h.is_use ASC,c.discount DESC ,c.add_time DESC')
    			->select();

    	return $data;
    }

    public function getSum($where,$field){
        $data = $this->where($where)->sum($field);
        return $data;
    }
    /**
     * 获取一条用户优惠券信息
     * @param $where
     * @param string $field
     * @return mixed
     * @author: 张涛
     * @date: 2020/8/22
     */
    public function getOneUserCoupon($where, $field = 'c.*,h.*')
    {
        $data = $this->alias('h')
            ->leftJoin('card_new_coupon c', 'h.coupon_id=c.coupon_id')
            ->field($field)
            ->where($where)
            ->order('h.is_use ASC,c.discount DESC ,c.add_time DESC')
            ->find();
        return $data;
    }

}