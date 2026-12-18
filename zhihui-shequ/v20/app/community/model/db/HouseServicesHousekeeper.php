<?php


namespace app\community\model\db;

use think\Model;

class HouseServicesHousekeeper extends Model
{
    public function getList($where=[],$field=true)
    {
        $data = $this->where($where)->field($field)->select();
        return $data;
    }
}