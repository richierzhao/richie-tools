<?php
/**
 * 外卖商品model
 * Created by vscode.
 * Author: hengtingmei
 * Date Time: 2020/5/19 09:35
 */

namespace app\shop\model\db;
use think\Model;
use think\facade\Env;
class ShopGoods extends Model {
    use \app\common\model\db\db_trait\CommonFunc;
    /**
     * 根据条件获取商品列表
     * @param $where
     * @param $order 排序
     * @return array|bool|Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getGoodsListByCondition($where, $order=[], $limit='0', $page='1') {
       if(empty($where)) {
            return false;
        }
        $this->name = _view($this->name);
        if($limit>0){
            $result = $this->where($where)
                            ->order($order)
                            ->page($page,$limit)
                            ->select();
        }else{
            $result = $this->where($where)->order($order)->select();
        }
        return $result;
    }

    
    /**
     * 根据id获取商品
     * @param $goodsId
     * @return array|bool|Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getGoodsByGoodsId($goodsId) {
        if(empty($goodsId)) {
             return false;
        }
        
        $where = [
            'goods_id' => $goodsId
        ];

        $this->name = _view($this->name);
        $result = $this->where($where)->find();
        return $result;
    }
    
	/**
     * 根据条件获取其他模块商品列表
     * @param $tableName string 其它商品表名
     * @param $where array 条件
     * @param $order array 排序
     * @return array|bool|Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getGoodsListByModule($tableName, $where=[], $order=[], $limit='0', $page='1') {
        if(empty($tableName)) {
            return false;
        }
        // 表前缀
        $prefix = config('database.connections.mysql.prefix');
        $this->name = _view($this->name);
        if($tableName == 'mall_goods'){
            if($limit>0){
                $result = $this->alias('s')
                    ->join($prefix.$tableName.' t','s.goods_id = t.common_goods_id')
                    ->where($where)
                    ->page($page,$limit)
                    ->order($order)
                    ->select();
            }else{
                $result = $this->alias('s')
                    ->join($prefix.$tableName.' t','s.goods_id = t.common_goods_id')
                    ->where($where)
                    ->order($order)
                    ->select();
            }
        }else{
            $this->name = _view($this->name);
            if($limit>0){
                $result = $this->alias('s')
                    ->join($prefix.$tableName.' t','s.goods_id = t.goods_id')
                    ->where($where)
                    ->page($page,$limit)
                    ->order($order)
                    ->select();
            }else{
                $result = $this->alias('s')
                    ->join($prefix.$tableName.' t','s.goods_id = t.goods_id')
                    ->where($where)
                    ->order($order)
                    ->select();
            }
        }
        return $result;
    }


    /**
     * 根据条件获取其他模块商品总数
     * @param $tableName string 其它商品表名
     * @param $where array 条件
     * @return array|bool|Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getGoodsCountByModule($tableName, $where=[]) {
        if(empty($tableName)) {
            return false;
        }

        // 表前缀
        $prefix = config('database.connections.mysql.prefix');
        $this->name = _view($this->name);
        $result = $this ->alias('s')
            ->join($prefix.$tableName.' t','s.goods_id = t.goods_id')
            ->where($where)
            ->count();
//        echo $this->getLastSql();die;
        return $result;
    }
    
	/**
     * 根据条件获取其他模块商品详情
     * @param $tableName string 其它商品表名
     * @param $goodsId intval 商品id
     * @return array|bool|Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getGoodsDetailByModule($tableName, $goodsId) {
        if(empty($tableName)) {
            return false;
        }
        
        // 表前缀
        $prefix = config('database.connections.mysql.prefix');

        $where = [
            's.goods_id' => $goodsId
        ];

        $this->name = _view($this->name);
        $result = $this ->alias('s')
                        ->join($prefix.$tableName.' t','s.goods_id = t.goods_id')
                        ->where($where)
                        ->find();
        return $result;
     }
    
    /**
     * 根据id更新数据
     * @param $goodsId
     * @param $data
     * @return array|bool|Model|null
     */
    public function updateByGoodsId($goodsId,$data) {
        if(!$goodsId || !$data){
            return false;
        }

        $where = [
            'goods_id' => $goodsId
        ];

        $result = $this->where($where)->update($data);
        return $result;
    }

    /**
     * @param $field_spec
     * @param $where
     * @return array
     *根据商品id获取规格信息
     * @author 朱梦群
     */
    public function getSpec($field_spec, $where)
    {
        $prefix = config('database.connection.mysql.prefix');

        $this->name = _view($this->name);
        $arr = $this->alias('s')
            ->join([$prefix . _view('shop_goods_spec') => 'gs'], 's.goods_id = gs.goods_id')
            ->field($field_spec)
            ->where($where)
            ->select();
        if (!empty($arr)) {
            return $arr->toArray();
        } else {
            return [];
        }
    }

    /**
     * @param $where
     * @param $whereTime
     * @return array
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * 获取时间段数据
     */
    public function getList($where,$whereTime){
        $result = $this->where($where)->whereTime('last_time',$whereTime)->count();
        return $result;
    }
}