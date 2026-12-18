<?php
/**
 * 门禁设备
 * @author weili
 * @datetime 2020/8/3
 */

namespace app\community\model\db;

use think\Model;
use think\Db;
class FaceUserBindDevice extends Model
{
    /**
     * 获取一条数据
     * @param $where
     * @param $field
     * @return array|Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getOne($where,$field){
        return $this->where($where)->field($field)->find();
    }

    public function getOneOrder($where = [], $field = true, $order = []) {
        $result = $this->field($field)->where($where)->order($order)->find();
        return $result;
    }

    /**
     * 插入一条数据
     * @param $data
     * @return int|string
     */
    public function addData($data){
        return $this->insert($data);
    }

    /**
     * 修改数据
     * @param $where
     * @param $data
     * @return bool
     */
    public function saveData($where,$data){
        return $this->where($where)->save($data);
    }

}