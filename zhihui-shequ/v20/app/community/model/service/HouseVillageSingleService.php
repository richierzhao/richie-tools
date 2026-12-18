<?php


namespace app\community\model\service;

use app\community\model\db\HouseNewChargeRule;
use app\community\model\db\HouseNewChargeStandardBind;
use app\community\model\db\HouseVillageBindPosition;
use app\community\model\db\HouseVillageSingle;
use app\community\model\db\HouseVillageFloor;
use app\community\model\db\HouseVillageLayer;
use app\community\model\db\HouseVillageUserBind;
use app\community\model\db\HouseVillageUserVacancy;
use app\traits\house\HouseTraits;

class HouseVillageSingleService
{
    public $db_house_village_single = '';
    public $db_house_village_floor = '';
    public $db_house_village_layer = '';
    public $db_house_village_user_vacancy = '';

	use HouseTraits;

    public function __construct()
    {
        $this->db_house_village_single = new HouseVillageSingle();
        $this->db_house_village_floor = new HouseVillageFloor();
        $this->db_house_village_layer = new HouseVillageLayer();
        $this->db_house_village_user_vacancy = new HouseVillageUserVacancy();
    }



    /**
     * 楼栋信息
     * @author lijie
     * @date_time 2021/07/16
     * @param array $where
     * @param bool $field
     * @return array|\think\Model|null
     */
    public function getSingleInfo($where=[],$field=true)
    {
        $data = $this->db_house_village_single->getOne($where,$field);
        return $data;
    }

    public function getSingleRawInfo($whereRaw,$field=true)
    {
        $data = $this->db_house_village_single->getRawOne($whereRaw,$field);
        return $data;
    }


    public function getFloorRawInfo($whereRaw,$field=true)
    {
        $data = $this->db_house_village_floor->getRawOne($whereRaw,$field);
        return $data;
    }
    public function getLayerRawInfo($whereRaw,$field=true)
    {
        $data = $this->db_house_village_layer->getRawOne($whereRaw,$field);
        return $data;
    }

    public function addSingleInfo($param)
    {
        $id = $this->db_house_village_single->addOne($param);
        return $id;
    }
    public function addFloorInfo($param)
    {
        $id = $this->db_house_village_floor->addOne($param);
        return $id;
    }
    public function addLayerInfo($param)
    {
        $id = $this->db_house_village_layer->addOne($param);
        return $id;
    }


    public function saveSingleInfo($where, $save) {
        $id = $this->db_house_village_single->saveOne($where, $save);
        return $id;
    }

    public function saveFloorInfo($where, $save) {
        $id = $this->db_house_village_floor->saveOne($where, $save);
        return $id;
    }

    public function saveLayerInfo($where, $save) {
        $id = $this->db_house_village_layer->saveOne($where, $save);
        return $id;
    }


    /**
     * 楼栋组织架构
     * @param array $where
     * @param bool $field
     * @return array
     * @author lijie
     * @date_time 2021/06/10
     */
    public function getNav($where = [], $field = true,$select=1)
    {
        $single_lists = $this->db_house_village_single->getList($where, $field,'sort DESC,id desc')->toArray();
        $items = [];
        foreach ($single_lists as $key => $value) {
            $list['permission_id'] = $value['id'];
            $list['title'] = $this->traitAutoFixLouDongTips($value['single_name'],true);
            if ($select==1){
                $list['disabled'] = true;
            }else{
                $list['disabled'] = false;
            }

            $list['slots'] = ['icon' => 'cluster'];
            $list['scopedSlots'] = ['switcherIcon' => 'single'];
            $list['key'] = $value['id'] . '|' . $value['single_name'] . '|' . 'single';
            $items[] = $list;
        }
        if ($items){
            $res = $this->getTree($items, 'floor',$select);
        }else{
            $res = [];
        }
        $data[0]['permission_id'] = 0;
        $data[0]['title'] = '房产';
        if ($select==1){
            $data[0]['disabled'] = true;
        }else{
            $data[0]['disabled'] = false;
        }
        $data[0]['scopedSlots'] = ['switcherIcon' => 'house'];
        if(empty($res)){
            $data[0]['disabled'] = true;
            $data[0]['scopedSlots'] = ['switcherIcon' => 'house_empty'];
        }
        $data[0]['slots'] = ['icon' => 'cluster'];
        $data[0]['key'] = '0|房产|house';
        $data[0]['children'] = $res;
        return $data;
    }

    public function getTree($arr = [], $type = '',$select=0)
    {
        foreach ($arr as $k => $v) {
            if ($type == 'floor') {
                $floor_list = $this->get_floor_list(['single_id' => $v['permission_id'], 'status' => 1], 'floor_id,floor_name');
                $list = [];
                foreach ($floor_list as $k1 => $v1) {
                    $list[$k1]['title'] = $this->traitAutoFixDanyuanTips($v1['floor_name'],true);
                    if($select==1){
                        $list[$k1]['disabled'] = true;
                    }else{
                        $list[$k1]['disabled'] = false;
                    }
                    $list[$k1]['slots'] = $v1['slots'];
                    $list[$k1]['scopedSlots'] = ['switcherIcon' => 'floor'];
                    $list[$k1]['parent_permission_id'] = $v['permission_id'];
                    $list[$k1]['permission_id'] = $v1['floor_id'];
                    $list[$k1]['key'] = $v1['key'];
                }
                $list = $this->getTree($list, 'layer',$select);
                if(empty($list)){
                    $arr[$k]['disabled'] = true;
                    $arr[$k]['scopedSlots'] = ['switcherIcon' => 'single_empty'];
                }
                $arr[$k]['children'] = $list;
            } elseif ($type == 'layer') {
                $layer_list = $this->get_layer_list(['floor_id' => $v['permission_id'], 'status' => 1], 'id,layer_name');
                $list = [];
                foreach ($layer_list as $k2 => $v2) {
                    $list[$k2]['title'] = $this->traitAutoFixLoucengTips($v2['layer_name'],true);
                    if($select==1){
                        $list[$k2]['disabled'] = true;
                    }else{
                        $list[$k2]['disabled'] = false;
                    }
                    $list[$k2]['slots'] = $v2['slots'];
                    $list[$k2]['scopedSlots'] = ['switcherIcon' => 'layer'];
                    $list[$k2]['parent_permission_id'] = $v['permission_id'];
                    $list[$k2]['permission_id'] = $v2['id'];
                    $list[$k2]['key'] = $v2['key'];
                }
                $list = $this->getTree($list, 'room');
                if(empty($list)){
                    $arr[$k]['disabled'] = true;
                    $arr[$k]['scopedSlots'] = ['switcherIcon' => 'floor_empty'];
                }
                $arr[$k]['children'] = $list;
            } elseif ($type == 'room') {
                $room_list = $this->get_room_list([['layer_id','=',$v['permission_id']],['is_del','=',0],['status','in',[1,2,3]]], 'pigcms_id,room',$v['permission_id']);
                $list = [];
                foreach ($room_list as $k3 => $v3) {
                    $list[$k3]['title'] = $v3['title'];
                    $list[$k3]['disabled'] = false;
                    $list[$k3]['slots'] = $v3['slots'];
                    $list[$k3]['scopedSlots'] = ['switcherIcon' => 'room'];
                    $list[$k3]['key'] = $v3['key'];
                }
                if(empty($list)){
                    $arr[$k]['disabled'] = true;
                    $arr[$k]['scopedSlots'] = ['switcherIcon' => 'layer_empty'];
                }
                $arr[$k]['children'] = $list;
            }
        }
        return $arr;
    }

    /**
     * 单元列表
     * @param array $where
     * @param bool $field
     * @return array
     * @author lijie
     * @date_time 2021/06/10
     */
    public function get_floor_list($where = [], $field = true)
    {
        $floor_list = $this->db_house_village_floor->getList($where, $field,'sort DESC,floor_id desc')->toArray();
        if ($floor_list) {
            foreach ($floor_list as $k => $v) {
                $floor_list[$k]['slots'] = ['icon' => 'user'];
                $floor_list[$k]['key'] = $v['floor_id'] . '|' . $v['floor_name'] . '|' . 'floor';
            }
        }
        return $floor_list;
    }

    /**
     * 获取单元信息
     * @author lijie
     * @date_time 2021/09/22
     * @param array $where
     * @param bool $field
     * @return array|\think\Model|null
     */
    public function getFloorInfo($where=[],$field=true)
    {
        $data = $this->db_house_village_floor->getOne($where,$field);
        return $data;
    }

    /**
     * 楼层列表
     * @param array $where
     * @param bool $field
     * @return array
     * @author lijie
     * @date_time 2021/06/10
     */
    public function get_layer_list($where = [], $field = true)
    {
        $layer_list = $this->db_house_village_layer->getList($where, $field,'sort DESC,id desc')->toArray();
        if ($layer_list) {
            foreach ($layer_list as $k => $v) {
                $layer_list[$k]['slots'] = ['icon' => 'user'];
                $layer_list[$k]['key'] = $v['id'] . '|' . $v['layer_name'] . '|' . 'layer';
            }
        }
        return $layer_list;
    }

    /**
     * 获取楼层信息
     * @author lijie
     * @date_time 2021/09/22
     * @param array $where
     * @param bool $field
     * @return array|\think\Model|null
     */
    public function getLayerInfo($where=[],$field=true)
    {
        $data = $this->db_house_village_layer->getOne($where,$field);
        return $data;
    }

    /**
     * 房间列表
     * @param array $where
     * @param int $layer_id
     * @param bool $field
     * @return array
     * @author lijie
     * @date_time 2021/06/10
     */
    public function get_room_list($where = [], $field = true,$layer_id=0)
    {
        $room_list = $this->db_house_village_user_vacancy->getList($where, $field)->toArray();
        $data = [];
        if ($room_list) {
            if($layer_id){
                $db_house_village_layer = new HouseVillageLayer();
                $layer_info = $db_house_village_layer->getOne(['id'=>$layer_id],'layer_name');
                $layer_name = $layer_info['layer_name'];
            }else{
                $layer_name = '';
            }
            foreach ($room_list as $k => $v) {
                if($layer_name){
                    if(strlen($v['room']) == 1){
                        $v['room'] = $layer_name . '0' . $v['room'];
                    }elseif (strlen($v['room']) == 2){
                        $v['room'] = $layer_name .$v['room'];
                    }
                }
                $data[$k]['title'] = $v['room'];
                $data[$k]['disabled'] = false;
                $data[$k]['slots'] = ['icon' => 'user'];
                $data[$k]['key'] = $v['pigcms_id'] . '|' . $v['room'] . '|' . 'room';
            }
        }
        return $data;
    }

    /**
     * 房间列表
     * @param array $where
     * @param bool $field
     * @param int $page
     * @param int $limit
     * @return array
     * @author zhubaodi
     * @date_time 2021/06/18
     */
    public function getVacancylist($id, $where = [], $field = true, $page, $limit,$nobinded=false)
    {
        // 房间ID
        $vacancy_id = [];
        // 根据收费标准获取所有已绑定的车位对应的业主信息
        $userBind = $this->getPositionToVacancy($id,'vacancy_id');
        if(!empty($userBind)){
            $vacancy_id = array_column($userBind,'vacancy_id');
        }
        //不需要已绑定的
        if($nobinded){
            $ruleBindVacancy=$this->getRuleBindToVacancy($id,'vacancy_id');
            if(!empty($ruleBindVacancy)){
                $vacancyArr = array_column($ruleBindVacancy,'vacancy_id');
                $vacancy_id=array_merge($vacancy_id,$vacancyArr);
            }
        }
        // 同一收费标准不能绑定同一业主的房产和车位  过滤已绑定车位的房间
        if(!empty($vacancy_id)){
            $where[] = ['a.pigcms_id','not in',$vacancy_id];
        }

        $count = $this->db_house_village_user_vacancy->count($where);
        $room_list = $this->db_house_village_user_vacancy->getLists($where, $field, $page, $limit)->toArray();
        if (empty($id)) {
            throw new \think\Exception("收费标准id不能为空");
        }
        $db_rule = new HouseNewChargeRuleService();
        $ruleInfo = $db_rule->getRuleInfo( $id);
        if (empty($ruleInfo)) {
            throw new \think\Exception("收费标准信息不存在");
        }
        if ($ruleInfo['charge_type']==2){
            $is_show = 1;
        }else{
            if (empty($ruleInfo['fees_type'])||($ruleInfo['bill_type']==1&&empty($ruleInfo['unit_gage']))||($ruleInfo['charge_type']==1&&empty($ruleInfo['unit_gage']))){
                $is_show= 2;
            } else {
                $is_show = 1;
            }
        }

        if (!empty($room_list)) {
            foreach ($room_list as $k => $v) {
                $room_list[$k] = $v;
                $room_list[$k]['show'] = true;
                if (empty($ruleInfo['fees_type'])||($ruleInfo['bill_type']==1&&empty($ruleInfo['unit_gage']))||($ruleInfo['charge_type']==1&&empty($ruleInfo['unit_gage']))){
                    $room_list[$k]['is_show']= 2;
                } else {
                    $room_list[$k]['is_show'] = 1;
                }

            }
        }

        $data = [];
        $data['is_show'] = $is_show;
        $data['count'] = $count;
        $data['list'] = $room_list;
        $data['total_limit'] = $limit;
        return $data;
    }

    //todo 获取楼栋列表
    public function getList($where,$field = true,$order='id DESC') {
        $list = $this->db_house_village_single->getList($where,$field,$order);
        return $list;
    }

    /**
     * 根据收费标准获取所有已绑定的车位对应的业主信息
     * User: zhanghan
     * Date: 2022/1/12
     * Time: 14:13
     * @param $id
     * @param string $field
     * @return array
     */
    public function getPositionToVacancy($id,$field = 'vacancy_id'){
        $standard_bind = new HouseNewChargeStandardBind();
        $user_bind = new HouseVillageUserBind();
        $position_bind = new HouseVillageBindPosition();

        $where_position = [];
        $where_position[] = ['rule_id','=',$id];
        $where_position[] = ['bind_type','=',2];
        $where_position[] = ['is_del','=',1];
        // 获取该收费规则下的所有绑定的车位id
        $position_id = [];
        $positionList = $standard_bind->getLists1($where_position,'position_id');
        if($positionList && !$positionList->isEmpty()){
            $position_id = array_column($positionList->toArray(),'position_id');
        }

        $userList = [];
        // 根据绑定车辆ID查询小区用户ID
        if(!empty($position_id)){
            $where_bind = [];
            $where_bind[] = ['position_id','in',$position_id];
            // 获取小区用户对应的车辆信息
            $positionBindList = $position_bind->getList($where_bind,'user_id');
            if($positionBindList && !$positionBindList->isEmpty()){
                $userList = array_column($positionBindList->toArray(),'user_id');
            }
        }

        // 根据小区用户ID查询绑定的房间ID
        $userBindList = [];
        if(!empty($userList)){
            $where_user = [];
            $where_user[] = ['pigcms_id','in',$userList];
            // 获取车位对应的用户信息房间信息
            $userList = $user_bind->getLimitUserList($where_user,0,$field);
            if($userList && !$userList->isEmpty()){
                $userBindList = $userList->toArray();
            }
        }
        return $userBindList;
    }
    //获取已绑定的房间
    public function  getRuleBindToVacancy($rule_id,$field = 'vacancy_id'){
        $standard_bind = new HouseNewChargeStandardBind();
        $whereArr = [];
        $whereArr[] = ['rule_id','=',$rule_id];
        $whereArr[] = ['bind_type','=',1];
        $whereArr[] = ['is_del','=',1];
        // 获取该收费规则下的所有绑定的车位id
        $tmpList = $standard_bind->getLists1($whereArr,$field);
        $tmpdatas=array();
        if($tmpList && !$tmpList->isEmpty()){
            $tmpdatas=$tmpList->toArray();
        }
        return $tmpdatas;
    }
}
