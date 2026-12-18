<?php


namespace app\community\model\db;

use think\Model;

class HouseVillageBindPosition extends Model
{
    /**
     * 添加用户绑定车位
     * @author lijie
     * @date_time 2020/02/02
     * @param $data
     * @return int|string
     */
    public function addOne($data)
    {
        $res = $this->insertGetId($data);
        return $res;
    }

    public function getList($where=[],$field=true)
    {
        $data = $this->where($where)->field($field)->select();
        return $data;
    }

    /**
     * 查询用户绑定车位
     * @author lijie
     * @date_time 2020/02/02
     * @param $where
     * @return array|Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getOne($where)
    {
        $data = $this->where($where)->find();
        return $data;
    }

    /**
     * 业主解绑车位
     * @author lijie
     * @date_time 2020/02/02
     * @param $where
     * @return bool
     * @throws \Exception
     */
    public function delOne($where)
    {
        $res = $this->where($where)->delete();
        return $res;
    }



    //todo 查询用户下车位数据
    public function getUserPosition($where,$column){
        $where2='';
        if(isset($where['_string']) && !empty($where['_string'])){
            $where2=$where['_string'];
            unset($where['_string']);
        }
        $list = $this->alias('b')
            ->leftJoin('house_village_parking_position p',' p.position_id = b.position_id')
            ->where($where)->where($where2)->column($column);
        return $list;
    }

    /**
     * 编辑车位
     * @author lijie
     * @date_time 2020/07/16 16:11
     * @param $where
     * @param $data
     * @return mixed
     */
    public function saveOne($where,$data)
    {
        $res = $this->where($where)->save($data);
        return $res;
    }

}