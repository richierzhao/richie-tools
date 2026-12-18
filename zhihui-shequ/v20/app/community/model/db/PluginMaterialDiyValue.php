<?php
/**
 * @author : liukezhu
 * @date : 2021/11/12
 */
namespace app\community\model\db;
use think\Model;

class PluginMaterialDiyValue extends Model{


    public function getList($where,$field='*',$order='id desc',$page=0,$limit=10)
    {
        $sql = $this->where($where)
            ->field($field)
            ->order($order);
        if($page){
            $list = $sql->page($page,$limit)->select();
        }else{
            $list = $sql->select();
        }
        return $list;
    }

    public function getCount($where)
    {
        $count = $this->where($where)->count();
        return $count;
    }

    /**
     * 获取一条数据
     * @param $where
     * @param string $field
     * @return array
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getOne($where,$field='*'){
        $sql = $this->where($where)
            ->field($field)
            ->find();
        if(!$sql->isEmpty()){
            $list = $sql->toArray();
        }else{
            $list = [];
        }
        return $list;
    }



}