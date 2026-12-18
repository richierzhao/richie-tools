<?php
/**
 * 优惠券发放
 * Created by PhpStorm.
 * User: chenxiang
 * Date: 2020/6/1 19:45
 */

namespace app\common\model\db;

use think\Model;

class SystemCouponHadpull extends Model
{
    use \app\common\model\db\db_trait\CommonFunc;
    //正常
    const CAN_USE = 0;

    //已使用
    const HAS_USED = 1;

    public function getUserCoupon($where, $field = 'c.*,h.*'){
        $data = $this->alias('h')
                ->leftJoin('system_coupon c', 'h.coupon_id=c.coupon_id')
                ->field($field)
                ->where($where)
                ->select();
        return $data;
    }
    /**
     * 优惠券发放计数
     * User: chenxiang
     * Date: 2020/6/1 19:47
     * @param array $where
     * @return int
     */
    public function countNum($where = []) {
        $result = $this->where($where)->count();
        return $result;
    }

    /**
     * 新增
     * User: chenxiang
     * Date: 2020/6/1 20:05
     * @param array $data
     * @return int
     */
    public function addAll($data = []) {
        $result = $this->insertAll($data);
        return $result;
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
            ->leftJoin('system_coupon c', 'h.coupon_id=c.coupon_id')
            ->field($field)
            ->where($where)
            ->find();
        return $data;
    }
}