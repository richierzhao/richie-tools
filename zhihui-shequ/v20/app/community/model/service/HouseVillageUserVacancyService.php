<?php


namespace app\community\model\service;
use app\community\model\db\HouseVillageFloor;
use app\community\model\db\HouseVillageLayer;
use app\community\model\db\HouseVillageSingle;
use app\community\model\db\HouseVillageUserBind;
use app\community\model\db\HouseVillageUserVacancy;
use app\community\model\db\MeterReadPerson;
use customization\customization;
use think\Exception;

class HouseVillageUserVacancyService
{
    use customization;

    public $houseVillageUserVacancyModel = '';

    public function __construct()
    {
        $this->houseVillageUserVacancyModel = new HouseVillageUserVacancy();
    }

    /**
     * 获取房间列表
     * @author lijie
     * @date_time 2020/07/24
     * @param $where
     * @param bool $field
     * @param $order
     * @param $page
     * @param $limit
     * @return array|\think\Model|null
     */
    public function getRoomListsByUserPhoneOrName($where,$field=true,$order,$page=0,$limit=15)
    {
        $house_village_user_vacancy = new HouseVillageUserVacancy();
        $service_house_village = new HouseVillageService();
        $user_lists = $house_village_user_vacancy->getRoomUserList($where,$field,$order,$page,$limit);
        if (!$user_lists || $user_lists->isEmpty()) {
            $user_lists = [];
        } else {
            foreach ($user_lists as &$val) {
                if (isset($val['bind_number']) && $val['bind_number']) {
                    $val['usernum'] = $val['bind_number'];
                }
                $val['address'] = $service_house_village->getSingleFloorRoom($val['single_id'],$val['floor_id'],$val['layer_id'],$val['room_id'],$val['village_id']);
            }
        }
        return $user_lists;
    }

    /**
     * 获取条件下房间数量
     * @author lijie
     * @date_time 2020/08/03 13:34
     * @param $where
     * @param string $group
     * @return int
     */
    public function getRoomCount($where,$group='')
    {
        $count = $this->houseVillageUserVacancyModel->getVillageRoomNum($where,$group);
        return $count;
    }

    /**
     * 获取房间列表
     * @author lijie
     * @date_time 2020/11/02
     * @param $where
     * @param bool $field
     * @param string $order
     * @param int $worker_id
     * @param int $village_id
     * @return array|\think\Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getUserVacancy($where,$field=true,$order = 'pigcms_id desc',$worker_id=0,$village_id=0)
    {
        $db_house_village_user_vacancy = new HouseVillageUserVacancy();
        $db_meter_read_person = new MeterReadPerson();
        $data = $db_house_village_user_vacancy->getList($where,$field,$order);
        $dataList = [];
        foreach($data as $k=>$v){
            $list['page'] = $k+1;
            $list['room_id'] = $v['pigcms_id'];
            $list['floor_id'] = $v['floor_id'];
            $list['village_id'] = $v['village_id'];
            $list['layer'] = $v['layer'];
            $list['room'] = $v['room'];
            $list['pigcms_id'] = $v['pigcms_id'];
            $list['room_info'] = $v['layer'] . '#'.$v['room'];
            //类别
            $read_person = $db_meter_read_person->getLists(array('uid'=>$worker_id,'village_id'=>$village_id,'status'=>1));
            if(empty($read_person)){
                $this->returnCode('20090243');
            }
            foreach($read_person as $k1=>$v1){
                $read_persons[] = $v1['cate_id'];
            }
            $wheres[] = array('in',$read_persons);
            $water = $db_meter_read_person->getOne(['village_id'=>$v['village_id'],'cat_name'=>'水费'],$wheres);
            $electric = $db_meter_read_person->getOne(['village_id'=>$v['village_id'],'cat_name'=>'电费'],$wheres);
            $gas = $db_meter_read_person->getOne(['village_id'=>$v['village_id'],'cat_name'=>'燃气费'],$wheres);

            $water_data['village_id'] = $electric_data['village_id'] = $gas_data['village_id'] = $v['village_id'];
            $water_data['floor_id'] =$electric_data['floor_id'] =$gas_data['floor_id'] = $v['floor_id'];
            $water_data['room_id']=$electric_data['room_id']=$gas_data['room_id'] = $v['pigcms_id'];

            $water_data['cate_id'] = $water['id'];
            $electric_data['cate_id'] = $electric['id'];
            $gas_data['cate_id'] = $gas['id'];

            $water_record = $db_meter_read_person->getOne($water_data,array(),'','id DESC');
            $electric_record = $db_meter_read_person->getOne($electric_data,array(),'','id DESC');
            $gas_record = $db_meter_read_person->getOne($gas_data,array(),'','id DESC');

            if($water_record && $electric_record && $gas_record){
                if(date('d',$water_record['add_time']) >= $water['cycle_time']){

                    if(date('d',$electric_record['add_time']) >= $electric['cycle_time']){

                        if(date('d',$gas_record['add_time']) >= $gas['cycle_time']){
                            $list['status'] = 2;
                            $list['statusDesc'] = '已抄完';
                        }else{
                            $list['status'] = 1;
                            $list['statusDesc'] = '未抄完';
                        }
                    }else{
                        $list['status'] = 1;
                        $list['statusDesc'] = '未抄完';
                    }
                }else{
                    $list['status'] = 1;
                    $list['statusDesc'] = '未抄完';
                }

            }else{
                $list['status'] = 1;
                $list['statusDesc'] = '未抄完';
            }


            $dataList[] = $list;
        }
        $arr['vacancy_list'] = $dataList;
        if($data)
            $arr['total_page'] = count($data);
        else
            $arr['total_page'] = 0;
        return $arr;
    }

    /**
     * 房间详情
     * @author lijie
     * @date_time 2020/11/02
     * @param $where
     * @param bool $field
     * @return array|\think\Model|null
     */
    public function getUserVacancyInfo($where,$field=true)
    {
        $db_house_village_user_vacancy = new HouseVillageUserVacancy();
        $data = $db_house_village_user_vacancy->getOne($where,$field);
        return $data;
    }

    /**
     * 房间列表
     * @author lijie
     * @date_time 2020/11/03
     * @param $where
     * @param bool $field
     * @param string $order
     * @return array|\think\Model|null
     */
    public function getVacancyList($where,$field = true,$order='pigcms_id desc')
    {
        $db_house_village_user_vacancy = new HouseVillageUserVacancy();
        $data = $db_house_village_user_vacancy->getList($where,$field,$order);
        return $data;
    }

    /**
     * Notes: 更新用户绑定物业编号
     * @param $change_param
     * {
     *     'pigcms_id' => '1', // 修改用户编号的 用户小区绑定id 即用户绑定小区表格中pigcms_id
     * }
     * @return bool
     * @author: wanzy
     * @date_time: 2021/1/13 14:30
     */
    public function changeUserBindNumber($change_param) {
        if (empty($change_param) || !$change_param['pigcms_id']) {
            return false;
        }
        $pigcms_id = intval($change_param['pigcms_id']);
        $db_house_village_user_bind = new HouseVillageUserBind();
        $where_user_bind = [];
        $where_user_bind[] = ['pigcms_id','=', $pigcms_id];
        $field = 'pigcms_id, type, village_id, room_number, bind_number, vacancy_id';
        $user_bind = $db_house_village_user_bind->getOne($where_user_bind,$field);
        if (!$user_bind) {
            return false;
        }
        $user_bind = $user_bind->toArray();
        $db_house_village_user_vacancy = new HouseVillageUserVacancy();
        $save_data = [];
        if (in_array($user_bind['type'],[0,1,2,3]) && $user_bind['vacancy_id']) {
            // 如果是 业主 家属 租客 对应查询房屋 组成新的编号 然后记录上
            $vacancy_id = intval($user_bind['vacancy_id']);
            $where_vacancy = [];
            $where_vacancy[] = ['pigcms_id','=',$vacancy_id];
            $property_number_info = $db_house_village_user_vacancy->getOne($where_vacancy,'property_number');
            if (!$property_number_info) {
                fdump_api('房屋的物业编号未生成>>'.__LINE__,'house/change_user_bind_number_err_log',true);
                fdump_api($change_param,'house/change_user_bind_number_err_log',true);
                fdump_api($user_bind,'house/change_user_bind_number_err_log',true);
                return false;
            }
            $property_number_info = $property_number_info->toArray();
            $property_number = $property_number_info['property_number'];

            if ($user_bind['room_number']) {
                $bind_number = $property_number . $user_bind['room_number'];
                $where_repeat = [];
                $where_repeat[] = ['village_id','=',$user_bind['village_id']];
                $where_repeat[] = ['bind_number','=',$bind_number];
                $where_repeat[] = ['pigcms_id','<>', $pigcms_id];
                $repeat_id = $db_house_village_user_bind->getOne($where_repeat, 'pigcms_id');
                if ($repeat_id) {
                    $where_vacancy_max = [];
                    $where_vacancy_max[] = ['vacancy_id'=>$vacancy_id];
                    $where_vacancy_max[] = ['pigcms_id','<>', $pigcms_id];
                    $where_vacancy_max[] = ['status','<>', 4];
                    $room_number_info = $db_house_village_user_bind->getOne($where_vacancy_max,'MAX(room_number) as room_number_max');
                    $room_number_info = $room_number_info->toArray();
                    if ($room_number_info) {
                        $room_number_max = $room_number_info['room_number_max'] ? intval($room_number_info['room_number_max']) : 0;
                    } else {
                        $room_number_max = 0;
                    }
                    $room_number = intval($room_number_max) + 1;
                    $bind_number = $property_number . $room_number;
                    $save_data['room_number'] = $room_number;
                    if ($bind_number && $bind_number!=$user_bind['bind_number']) {
                        $save_data['bind_number'] = $bind_number;
                    }
                } elseif ($bind_number && $bind_number!=$user_bind['bind_number']) {
                    $save_data['bind_number'] = $bind_number;
                }
            } else {
                $where_vacancy_max = [];
                $where_vacancy_max[] = ['vacancy_id','=', $vacancy_id];
                $where_vacancy_max[] = ['pigcms_id','<>', $pigcms_id];
                $where_vacancy_max[] = ['status','<>', 4];
                $room_number_info = $db_house_village_user_bind->getOne($where_vacancy_max,'MAX(room_number) as room_number_max');
                $room_number_info = $room_number_info->toArray();
                if ($room_number_info) {
                    $room_number_max = $room_number_info['room_number_max'] ? intval($room_number_info['room_number_max']) : 0;
                } else {
                    $room_number_max = 0;
                }
                $room_number = intval($room_number_max) + 1;
                $bind_number = $property_number . $room_number;
                $save_data['room_number'] = $room_number;
                if ($bind_number && $bind_number!=$user_bind['bind_number']) {
                    $save_data['bind_number'] = $bind_number;
                }
            }
            if ($save_data) {
                $where_user_bind = [];
                $where_user_bind[] = ['pigcms_id','=', $pigcms_id];
                $user = $db_house_village_user_bind->saveOne($where_user_bind, $save_data);
                if (!$user) {
                    fdump_api('更改用户编号错误>>'.__LINE__,'house/change_user_bind_number_err_log',true);
                    fdump_api($pigcms_id,'house/change_user_bind_number_err_log',true);
                    fdump_api($vacancy_id,'house/change_user_bind_number_err_log',true);
                    fdump_api($property_number,'house/change_user_bind_number_err_log',true);
                    fdump_api($user_bind,'house/change_user_bind_number_err_log',true);
                    fdump_api($save_data,'house/change_user_bind_number_err_log',true);
                    fdump_api($db_house_village_user_bind->getDbError(),'house/change_user_bind_number_err_log',true);
                    fdump_api($db_house_village_user_bind->_sql(),'house/change_user_bind_number_err_log',true);
                }
            }
            return true;
        } else {
            // 当前其他身份 只处理 工作人员
            if (4==$user_bind['type']) {
                // 楼栋（00)单元（00）楼层（99） 楼层默认99
                $property_number = '000099';
                if ($user_bind['room_number']) {
                    $bind_number = $property_number . $user_bind['room_number'];
                    // 查询同一小区是否存在重复物业编号
                    $where_repeat = [];
                    $where_repeat[] = ['village_id','=',$user_bind['village_id']];
                    $where_repeat[] = ['bind_number','=',$bind_number];
                    $where_repeat[] = ['type','=', 4];
                    $where_repeat[] = ['pigcms_id','<>', $pigcms_id];
                    $repeat_id = $db_house_village_user_bind->getOne($where_repeat,'pigcms_id');
                    if ($repeat_id) {
                        $where_vacancy_max = [];
                        $where_vacancy_max[] = ['village_id','=',$user_bind['village_id']];
                        $where_vacancy_max[] = ['pigcms_id','<>', $pigcms_id];
                        $where_vacancy_max[] = ['type','in', '0,3'];
                        $where_vacancy_max[] = ['status','=', 1];
                        $room_number_info = $db_house_village_user_bind->getOne($where_vacancy_max,'MAX(room_number) as room_number_max');
                        $room_number_info = $room_number_info->toArray();
                        if ($room_number_info) {
                            $room_number_max = $room_number_info['room_number_max'] ? intval($room_number_info['room_number_max']) : 0;
                        } else {
                            $room_number_max = 0;
                        }
                        $room_number = intval($room_number_max) + 1;
                        $bind_number = $property_number . $user_bind['room_number'];
                        $save_data['room_number'] = $room_number;
                        if ($bind_number && $bind_number!=$user_bind['bind_number']) {
                            $save_data['bind_number'] = $bind_number;
                        }
                    } elseif ($bind_number && $bind_number!=$user_bind['bind_number']) {
                        $save_data['bind_number'] = $bind_number;
                    }
                } else {
                    $where_vacancy_max = [];
                    $where_vacancy_max[] = ['village_id','=',$user_bind['village_id']];
                    $where_vacancy_max[] = ['pigcms_id','<>', $pigcms_id];
                    $where_vacancy_max[] = ['type','=', 4];
                    $where_vacancy_max[] = ['status','<>', 4];
                    $room_number_info = $db_house_village_user_bind->getOne($where_vacancy_max,'MAX(room_number) as room_number_max');
                    $room_number_info = $room_number_info->toArray();
                    if ($room_number_info) {
                        $room_number_max = $room_number_info['room_number_max'] ? intval($room_number_info['room_number_max']) : 0;
                    } else {
                        $room_number_max = 0;
                    }
                    $room_number = intval($room_number_max) + 1;
                    $bind_number = $property_number . $user_bind['room_number'];
                    $save_data['room_number'] = $room_number;
                    if ($bind_number && $bind_number!=$user_bind['bind_number']) {
                        $save_data['bind_number'] = $bind_number;
                    }
                }
                if ($save_data) {
                    $where_user_bind = [];
                    $where_user_bind[] = ['pigcms_id','=', $pigcms_id];
                    $user = $db_house_village_user_bind->saveOne($where_user_bind, $save_data);
                    if (!$user) {
                        fdump_api('更改用户编号错误>>'.__LINE__,'house/change_user_bind_number_err_log',true);
                        fdump_api($pigcms_id,'house/change_user_bind_number_err_log',true);
                        fdump_api($property_number,'house/change_user_bind_number_err_log',true);
                        fdump_api($user_bind,'house/change_user_bind_number_err_log',true);
                        fdump_api($save_data,'house/change_user_bind_number_err_log',true);
                        fdump_api($db_house_village_user_bind->getDbError(),'house/change_user_bind_number_err_log',true);
                        fdump_api($db_house_village_user_bind->_sql(),'house/change_user_bind_number_err_log',true);
                    }
                }
                return true;
            }
        }
        return true;
    }

    /**
     * 小区房间模糊搜索
     * User: zhanghan
     * Date: 2022/1/5
     * Time: 13:30
     * @param $param
     * @param string $order
     * @return array
     */
    public function getUserVacancySearchList($param,$order = 'pigcms_id desc'){
        $db_house_village_user_vacancy = new HouseVillageUserVacancy();

        $where = [];
        $where[] = ['village_id','=',$param['village_id']];
        $field = 'distinct property_number as text';
        switch ($param['option_type']){
            case 2:
                $field = 'distinct name as text';
                $where[] = ['name','like','%'.$param['search_keyword'].'%'];
                break;
            case 3:
                $field = 'distinct phone as text';
                $where[] = ['phone','like','%'.$param['search_keyword'].'%'];
                break;
            default:
                if(strpos($param['search_keyword'],'-') !== false){
                    $where = $this->propertyNumberMatching($where,$param['search_keyword'],$param['village_id']);
                }else{
                    $where[] = ['property_number','like','%'.$param['search_keyword'].'%'];
                }
                break;
        }
        $data = $db_house_village_user_vacancy->getList($where,$field,$order);
        return $data;
    }


    public function getRoomRawInfo($whereRaw,$field=true)
    {
        $data = $this->houseVillageUserVacancyModel->getRawOne($whereRaw,$field);
        return $data;
    }

    public function saveRoomsInfo($where, $save) {
        $id = $this->houseVillageUserVacancyModel->saveOne($where, $save);
        return $id;
    }

    public function addRoomsInfo($param)
    {
        $id = $this->houseVillageUserVacancyModel->addOne($param);
        return $id;
    }

    /**
     * 物业编号快速匹配  // 延华定制
     * User: zhanghan
     * Date: 2022/2/24
     * Time: 11:11
     * @param $where
     * @param $search_keyword
     * @return mixed
     */
    public function propertyNumberMatching($where,$search_keyword,$village_id){
        $db_single = new HouseVillageSingle();
        $db_floor = new HouseVillageFloor();
        $db_layer = new HouseVillageLayer();

        $room_arr = explode('-',$search_keyword);
        if(count($room_arr) < 2){
            $where[] = ['property_number','=',$search_keyword];
            return $where;
        }

        $floor_name = ''; // 单元名称
        $layer_name = ''; // 楼层名称
        $single_name = $room_arr[0]; // 楼栋名称
        $room_name = $room_arr[count($room_arr)-1]; // 房间名称
        if (count($room_arr) == 3){
            $floor_name = $room_arr[1];
        }elseif (count($room_arr) == 4){
            $floor_name = $room_arr[1];
            $layer_name = $room_arr[2];
        }

        // 查询楼栋ID
        $single_id = $db_single->getOneColumn([['single_name', '=', $single_name],['village_id', '=', $village_id]]);
        $where[] = ['single_id','in',$single_id];
        // 查询单元ID
        if(!empty($floor_name)){
            $floor_id = $db_floor->getOneColumn([['single_id', 'in', $single_id],['floor_name', '=', $floor_name],['village_id', '=', $village_id]]);
            $where[] = ['floor_id','in',$floor_id];
        }
        // 查询楼层ID
        if(!empty($layer_name)){
            $layer_id = $db_layer->getOneColumn([['single_id', 'in', $single_id],['layer_name', '=', $layer_name],['village_id', '=', $village_id]]);
            $where[] = ['layer_id','in',$layer_id];
        }
        if(!empty($room_name)){
            $where[] = ['room','=',$room_name];
        }
        return $where;
    }
}