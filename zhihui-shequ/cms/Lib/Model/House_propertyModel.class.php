<?php
class House_propertyModel extends Model{

    public function get_room_limit_num($id){

        // 考虑到禁止也有可能开启所以禁止状态也计算数量
        $where = array(
            'hp.id' => $id,
            'hv.status' => array('in', array(1,2)),
            'hvu.status' => array('in', array(0,1,3)),
            'hvu.is_del' => 0,
        );
        $field = 'count(hvu.pigcms_id) as room_num';

        $limit_info = $this->join('as hp LEFT JOIN '.C('DB_PREFIX').'house_village as hv ON hp.id=hv.property_id LEFT JOIN '.C('DB_PREFIX').'house_village_user_vacancy as hvu ON hv.village_id=hvu.village_id')
                     ->where($where)->distinct('hvu.pigcms_id')->field($field)->find();

        if (empty($limit_info)) {
            $limit_info['room_num'] = 0;
        }
        $room_limit_num = $this->where(array('id'=>$id))->getField('room_limit_num');
        $limit_info['room_limit_num'] = $room_limit_num;
        if ($limit_info['room_num']>0) {
            $limit_info['surplus_room_num'] = intval($room_limit_num) - intval($limit_info['room_num']);
        } else {
            $limit_info['surplus_room_num'] = intval($room_limit_num);
        }
        return $limit_info;
    }
}
?>