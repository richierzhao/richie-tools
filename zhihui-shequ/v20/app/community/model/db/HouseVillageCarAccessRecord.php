<?php
/**
 * @author : liukezhu
 * @date : 2022/1/13
 */
namespace app\community\model\db;

use think\Model;

class HouseVillageCarAccessRecord extends Model{

    /**
     * 插入数据
     * @author: liukezhu
     * @date : 2022/1/13
     * @param $data
     * @return int|string
     */
    public function addOne($data)
    {
        $res = $this->insertGetId($data);
        return $res;
    }

    /**
     *更新数据
     * @author: liukezhu
     * @date : 2022/1/13
     * @param $where
     * @param $data
     * @return mixed
     */
    public function saveOne($where,$data)
    {
        $data = $this->where($where)->save($data);
        return $data;
    }

    /**
     * 查询单条
     * @author: liukezhu
     * @date : 2022/1/13
     * @param $where
     * @param bool $field
     * @return mixed
     */
    public function getOne($where,$field =true,$order='record_id DESC'){
        $info = $this->field($field)->where($where)->order($order)->find();
        return $info;
    }


    /**
     * 查询总数
     * @author: liukezhu
     * @date : 2022/1/19
     * @param $where
     * @return mixed
     */
    public function getCount($where){
        $data = $this->where($where)->count();
        return $data;
    }


    /**
     * 查询列表
     * @author: liukezhu
     * @date : 2022/1/12
     * @param $where
     * @param bool $field
     * @param int $page
     * @param int $limit
     * @param string $order
     * @return mixed
     */
    public function get_list($where,$field=true,$page=0,$limit=15,$order='record_id DESC')
    {
        if ($page){
            $data = $this->where($where)->field($field)->page($page,$limit)->order($order)->select();
        }else{
            $data = $this->where($where)->field($field)->order($order)->select();
        }
        //echo $this->getLastSql();
        return $data;
    }

    public function getSum($where=[],$sum='total')
    {
        $sum = $this->where($where)->sum($sum);
        //echo $this->getLastSql();
        return $sum;
    }

    /**
     * 查询列表
     * @author: liukezhu
     * @date : 2022/1/12
     * @param $where
     * @param bool $field
     * @param int $page
     * @param int $limit
     * @param string $order
     * @return mixed
     */
    public function getList($where,$field=true,$page=0,$limit=15,$order='a.record_id DESC')
    {
        $data = $this->where($where)->field($field);
        if ($page){
            $data=$data->page($page,$limit)->order($order)->select();
        }else{
            $data = $data->order($order)->select();
        }
        print_r($data);exit;
        return $data;
    }

    /**
     * 查询列表
     * @author: liukezhu
     * @date : 2022/1/12
     * @param $where
     * @param bool $field
     * @param int $page
     * @param int $limit
     * @param string $order
     * @return mixed
     */
    public function getCounts($where)
    {
        $data = $this->alias('a')
            ->leftJoin('house_village_car_access_record b','b.order_id=a.order_id')
            ->where($where)->count();
        return $data;
    }
}