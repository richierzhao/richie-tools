<?php
namespace app\mall\model\db;

use think\Model;
use think\facade\Db;
class MallOrderRefund extends Model{
	use \app\common\model\db\db_trait\CommonFunc;

    public function getInfo($where, $field, $page = '', $pageSize = '')
    {
        $prefix = config('database.connections.mysql.prefix');
            if ($page && $pageSize) {
                $arr = $this->alias('r')
                    ->field($field)
                    ->join($prefix .'mall_order o', 'o.order_id=r.order_id')
                    ->join($prefix .'merchant mr', 'mr.mer_id=o.mer_id')
                    ->join($prefix .'merchant_store s', 's.store_id=o.store_id')
                    ->where($where)
                    ->order('r.create_time desc')
                    ->page($page, $pageSize)
                    ->select();
            } else {
                $arr = $this->alias('r')
                    ->field($field)
                    ->join($prefix .'mall_order o', 'o.order_id=r.order_id')
                    ->join($prefix .'merchant mr', 'mr.mer_id=o.mer_id')
                    ->join($prefix .'merchant_store s', 's.store_id=o.store_id')
                    ->where($where)
                    ->order('r.create_time desc')
                    ->select();
            }
        if (!empty($arr)) {
            return $arr->toArray();
        } else {
            return [];
        }
    }

    /**
     * @param $where
     * @param $field
     * @param string $page
     * @param string $pageSize
     * @return array
     * 店铺信息
     */
    public function getInfoByStore($where, $field, $page = '', $pageSize = '')
    {
        $prefix = config('database.connections.mysql.prefix');
        if ($page && $pageSize) {
            $arr = $this->alias('r')
                ->field($field)
                ->join($prefix .'mall_order o', 'o.order_id=r.order_id')
                ->join($prefix .'merchant mr', 'mr.mer_id=o.mer_id')
                ->join($prefix .'merchant_store s', 's.store_id=o.store_id')
                ->where($where)
                ->order('r.create_time desc')
                ->page($page, $pageSize)
                ->select();
        } else {
            $arr = $this->alias('r')
                ->field($field)
                ->join($prefix .'mall_order o', 'o.order_id=r.order_id')
                ->join($prefix .'merchant mr', 'mr.mer_id=o.mer_id')
                ->join($prefix .'merchant_store s', 's.store_id=o.store_id')
                ->where($where)
                ->order('r.create_time desc')
                ->select();
        }
        if (!empty($arr)) {
            return $arr->toArray();
        } else {
            return [];
        }
    }
}