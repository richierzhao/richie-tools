<?php


namespace app\community\controller\village_api;


use app\common\model\service\plan\PlanService;
use app\community\controller\CommunityBaseController;
use app\community\model\db\HouseVillageMeterReading;
use app\community\model\service\HouseNewCashierService;
use app\community\model\service\HouseNewChargeRuleService;
use app\community\model\service\HouseNewMeterService;
use app\community\model\service\HouseVillageService;
use app\community\model\service\HouseVillageSingleService;
use app\community\model\service\HouseVillageUserBindService;
use app\community\model\service\HouseVillageUserVacancyService;
use app\community\model\service\HouseWorkerService;
use app\community\model\service\StorageService;

class HouseMeterController extends CommunityBaseController
{
    /**
     * 抄表列表
     * @author lijie
     * @date_time 2021/07/09
     * @return \json
     */
    public function getMeterProject()
    {
        $village_id = $this->adminUser['village_id'];
        $page = $this->request->post('page',1);
        $service_house_new_meter = new HouseNewMeterService();
        $where[] = ['p.village_id','=',$village_id];
        $where[] = ['p.status','=',1];
        $where[] = ['c.charge_type','in',['water','electric','gas']];
        try{
            $data = $service_house_new_meter->getMeterProject($where,'p.name as project_name,c.charge_number_name as subject_name,charge_type,p.id as project_id',$page,15,'p.id DESC')->toArray();
            if($data){
                $service_house_new_charge_rule = new HouseNewChargeRuleService();
                foreach ($data as $k=>$v){
                    $rule_id = $service_house_new_charge_rule->getValidChargeRule($v['project_id']);
                    if(!$rule_id){
                        unset($data[$k]);
                        continue;
                    }
                    $rule_info = $service_house_new_charge_rule->getCallInfo(['r.id'=>$rule_id],'r.charge_name,r.unit_price,r.rate,r.id as rule_id');
                    $data[$k]['charge_name'] = $v['project_name'];//注意这个字段转成了项目名称
                    $data[$k]['rule_name'] = $rule_info['charge_name'];// 这个字段才是标准名称
                    $data[$k]['unit_price'] = $rule_info['unit_price'];
                    $data[$k]['rate'] = $rule_info['rate'];
                    $data[$k]['rule_id'] = $rule_info['rule_id'];
                }
                $data = array_values($data);
            }
            $count = $service_house_new_meter->getMeterProjectCount($where);
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        $res['total_limit'] = 15;
        $res['list'] = $data;
        $res['count'] = $count;
        return api_output(0,$res);
    }

    /**
     * 负责人列表
     * @author lijie
     * @date_time 2021/07/09
     * @return \json
     */
    public function getMeterDirectorList()
    {
        $village_id = $this->adminUser['village_id'];
        $page = $this->request->post('page',1);
        $project_id = $this->request->post('project_id',0);
        $service_house_new_meter = new HouseNewMeterService();
        if($project_id){
            $where[] = ['project_id','=',$project_id];
        }
        $where[] = ['village_id','=',$village_id];
        $where[] = ['status','in',[1,2]];
        try{
            $data = $service_house_new_meter->getMeterDirectorList($where,true,$page,15,'id DESC');
            $count = $service_house_new_meter->getMeterDirectorCount($where);
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        $res['list'] = $data;
        $res['count'] = $count;
        $res['total_limit'] = 15;
        return api_output(0,$res);
    }

    /**
     * 添加负责人
     * @author lijie
     * @date_time 2021/07/09
     * @return \json
     */
    public function addMeterDirector()
    {
        $village_id = $this->adminUser['village_id'];
        $name = $this->request->post('name','');
        $phone = $this->request->post('phone','');
        $status = $this->request->post('status',1);
        $worker_id = $this->request->post('worker_id',0);
        $day = $this->request->post('day',1);
        $dateDay = $this->request->post('dateDay','09:00');
        $project_id = $this->request->post('project_id',0);
        if(!$project_id || !$worker_id || !$status)
            return api_output_error(1001,'缺少必传参数');
        $service_house_new_meter = new HouseNewMeterService();
        $data['name'] = $name;
        $data['phone'] = $phone;
        $data['status'] = $status;
        $data['worker_id'] = $worker_id;
        $data['project_id'] = $project_id;
        $data['village_id'] = $village_id;
        $data['add_time'] = time();
        $data['notice_time'] =$day.','.$dateDay;
        try{
            $id = $service_house_new_meter->addMeterDirector($data);
            if($id){
                if(date('d') > $day){
                    $time = strtotime(date('Y-m',strtotime('+1 month')).'-'.$day.' '.$dateDay);
                }else{
                    $time = strtotime(date('Y-m').'-'.$day.' '.$dateDay);
                }
                /*
                $service_plan = new PlanService();
                $param['plan_time'] = $time;
                $param['space_time'] = 0;
                $param['add_time'] = time();
                $param['file'] = 'sub_village_send_meter_message';
                $param['time_type'] = 1;
                $param['unique_id'] = 'worker_meter_message_'.$id;
                $param['param'] = ['director_id'=>$id];
                $service_plan->addTask($param,1);
                */
            }
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        if($id)
            return api_output(0,[],'添加成功');
        return api_output_error(1001,'服务异常');
    }

    /**
     * 修改负责人信息
     * @author lijie
     * @date_time 2021/07/09
     * @return \json
     */
    public function saveMeterDirector()
    {
        $id = $this->request->post('id',0);
        $name = $this->request->post('name','');
        $phone = $this->request->post('phone','');
        $status = $this->request->post('status',1);
        $worker_id = $this->request->post('worker_id',0);
        $day = $this->request->post('day',1);
        $dateDay = $this->request->post('dateDay','09:00');
        if(!$worker_id || !$status || !$id)
            return api_output_error(1001,'缺少必传参数');
        $service_house_new_meter = new HouseNewMeterService();
        $data['name'] = $name;
        $data['phone'] = $phone;
        $data['status'] = $status;
        $data['worker_id'] = $worker_id;
        $data['update_time'] = time();
        $data['notice_time'] =$day.','.$dateDay;
        try{
            $res = $service_house_new_meter->saveMeterDirector(['id'=>$id],$data);
            if($res){
                $service_plan = new PlanService();
                //$process_info = $service_plan->getOne(['unique_id'=>'worker_meter_message_'.$id]);
                if(date('d') > $day){
                    $time = strtotime(date('Y-m',strtotime('+1 month')).'-'.$day.' '.$dateDay);
                }else{
                    $time = strtotime(date('Y-m').'-'.$day.' '.$dateDay);
                }
                /*
                $service_plan = new PlanService();
                $param['plan_time'] = $time;
                $param['space_time'] = 0;
                $param['add_time'] = time();
                $param['file'] = 'sub_village_send_meter_message';
                $param['time_type'] = 1;
                $param['unique_id'] = 'worker_meter_message_'.$id.time();
                $param['param'] = ['director_id'=>$id];
                $service_plan->addTask($param,1);
                */
            }
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        if($res)
            return api_output(0,[],'编辑成功');
        return api_output_error(1001,'服务异常');
    }

    /**
     * 删除负责人
     * @author lijie
     * @date_time 2021/07/09
     * @return \json
     */
    public function delMeterDirector()
    {
        $id = $this->request->post('id',0);
        if(!$id)
            return api_output_error(1001,'缺少必传参数');
        $service_house_new_meter = new HouseNewMeterService();
        try{
            $res = $service_house_new_meter->saveMeterDirector(['id'=>$id],['status'=>4]);
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        return api_output(0,[],'删除成功');
    }

    /**
     * 工作人员列表
     * @author lijie
     * @date_time 2021/07/09
     * @return \json
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getWorkers()
    {
        $village_id = $this->adminUser['village_id'];
        $service_house_workers = new HouseWorkerService();
        $where[] = ['village_id','=',$village_id];
        $where[] = ['status','=',1];
        $where[] = ['is_del','=',0];
        $data = $service_house_workers->getWorker($where,'wid,name,type,phone');
        return api_output(0,$data);
    }

    /**
     * 负责人详情
     * @author lijie
     * @date_time 2021/07/10
     * @return \json
     */
    public function getWorkerInfo()
    {
        $id = $this->request->post('id',0);
        if(!$id)
            return api_output_error(1001,'缺少必传参数');
        $service_house_new_meter = new HouseNewMeterService();
        try{
            $data = $service_house_new_meter->getMeterDirectorInfo(['id'=>$id],true);
            $notice_time = explode(',',$data['notice_time']);
            $data['day'] = $notice_time[0];
            $data['dateDay'] = $notice_time[1];
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        return api_output(0,$data);
    }

    /**
     * 抄表录入
     * @author lijie
     * @date_time 2021/07/10
     * @return \json
     */
    public function meterReadingAdd()
    {
        $village_id = $this->adminUser['village_id'];
        $uid=$this->login_role== 5?$this->_uid:0;
        $single_id = $this->request->post('single_id',0);
        $floor_id = $this->request->post('floor_id',0);
        $layer_id = $this->request->post('layer_id',0);
        $vacancy_id = $this->request->post('vacancy_id',0);
        $start_ammeter = $this->request->post('start_ammeter',0);
        $last_ammeter = $this->request->post('last_ammeter',0);
        $charge_name = $this->request->post('charge_name','');
        $unit_price = $this->request->post('unit_price',0);
        $charge_type = $this->request->post('charge_type','');
        $rule_id = $this->request->post('rule_id',0);
        $project_id = $this->request->post('project_id',0);
        $rate = $this->request->post('rate',1);
        $note = $this->request->post('note','');
        $service_house_village_user_bind = new HouseVillageUserBindService();
        $service_house_new_charge_rule = new HouseNewChargeRuleService();
        $service_house_new_meter = new HouseNewMeterService();
        $service_house_village = new HouseVillageService();
        $service_house_new_cashier = new HouseNewCashierService();
        if(!$single_id || !$floor_id || !$layer_id || !$vacancy_id || !$last_ammeter || !$rate || empty($charge_name) || empty($charge_type))
            return api_output_error(1001,'缺少必传参数');
        if($last_ammeter < 0 || $start_ammeter < 0)
            return api_output_error(1001,'抄表起始度不能小于0');
        $res = $service_house_new_meter->getIsBind(['project_id'=>$project_id,'vacancy_id'=>$vacancy_id,'is_del'=>1]);
        if(empty($res)){
            return api_output_error(1001,'当前房间没有绑定该收费项目');
        }
        $info = $service_house_new_charge_rule->getCallInfo(['r.id'=>$rule_id],'n.charge_type,r.*,p.type');
        /*
        $condition1 = [];
        $condition1[] = ['vacancy_id','=',$vacancy_id];
        $condition1[] = ['status','=',1];
        $condition1[] = ['type','in',[0,3,1,2]];
        $bind_list = $service_house_village_user_bind->getList($condition1,true);
        */
        $service_house_village_user_vacancy = new HouseVillageUserVacancyService();
        $whereArrTmp=array();
        $whereArrTmp[]=array('pigcms_id','=',$vacancy_id);
        $whereArrTmp[]=array('user_status','=',2);  // 2未入住
        $whereArrTmp[]=array('status','in',[1,2,3]);
        $whereArrTmp[]=array('is_del','=',0);
        $room_vacancy=$service_house_village_user_vacancy->getUserVacancyInfo($whereArrTmp);
        $not_house_rate = 100;
        if($room_vacancy && !$room_vacancy->isEmpty()){
            $room_vacancy = $room_vacancy->toArray();
            if(!empty($room_vacancy)){
                $not_house_rate = $info['not_house_rate'];
            }
        }
        $projectBindInfo = $service_house_new_charge_rule->getBindDetail(['project_id'=>$info['charge_project_id'],'rule_id'=>$info['id'],'vacancy_id'=>$vacancy_id]);
        if(isset($projectBindInfo) && !empty($projectBindInfo)){
            if($projectBindInfo['custom_value']){
                $custom_value = $projectBindInfo['custom_value'];
                $custom_number=$custom_value;
            }else{
                $custom_value = 1;
            }
        }else{
            $custom_value = 1;
        }
        $user_info = $service_house_village_user_bind->getBindInfo([['vacancy_id','=',$vacancy_id],['status','=',1],['type','in',[0,3]]],'uid,name,phone,pigcms_id,village_id');

        $system_remarks=(new StorageService())->getRoleData($this->_uid,$this->login_role,$this->adminUser);

        $insertData['village_id'] = $village_id;
        $insertData['single_id'] = $single_id;
        $insertData['floor_id'] = $floor_id;
        $insertData['layer_id'] = $layer_id;
        $insertData['layer_num'] = $vacancy_id;
        $insertData['charge_name'] = $charge_name;
        $insertData['unit_price'] = $unit_price;
        $insertData['start_ammeter'] = $start_ammeter;
        $insertData['last_ammeter'] = $last_ammeter;
        $insertData['rate'] = $rate;
        $insertData['note'] = $note;
        $insertData['cost_num'] = $last_ammeter-$start_ammeter;
        $insertData['cost_money'] = $insertData['cost_num']*$unit_price*$rate*($not_house_rate/100)*$custom_value;
        $insertData['add_time'] = time();
        $insertData['project_id'] = $project_id;
        $insertData['role_id'] = $uid?$uid:0;

        //todo 同步写入关联数据
        $insertData['user_name'] = $user_info['name'];
        $insertData['user_bind_id'] = $user_info['pigcms_id'];
        $insertData['user_bind_phone'] = $user_info['phone'];
        $insertData['work_name'] = $system_remarks['account'];

        try{
            $id = $service_house_new_meter->addMeterReading($insertData);
            if($id){
                if($user_info){
                    $orderData['uid'] = $user_info['uid'];
                    $orderData['name'] = $user_info['name'];
                    $orderData['phone'] = $user_info['phone'];
                    $orderData['pigcms_id'] = $user_info['pigcms_id'];
                }
                $village_info = $service_house_village->getHouseVillageInfo(['village_id'=>$village_id],'property_id');
                $orderData['meter_reading_id'] = $id;
                $orderData['property_id'] = $village_info['property_id'];
                $orderData['village_id'] = $village_id;
                $orderData['order_type'] = $charge_type;
                $orderData['order_name'] = $charge_name;
                $orderData['room_id'] = $vacancy_id;
                $orderData['total_money'] = $insertData['cost_money'];
                $orderData['modify_money'] = $orderData['total_money'];
                $orderData['project_id'] = $project_id;
                $orderData['rule_id'] = $rule_id;
                $orderData['unit_price'] = $unit_price;
                $orderData['last_ammeter'] = $start_ammeter;
                $orderData['now_ammeter'] = $last_ammeter;
                $orderData['add_time'] = time();
                if($not_house_rate>0 && $not_house_rate<100){
                    $orderData['not_house_rate'] = $not_house_rate;
                }
                if(isset($custom_number)){
                    $orderData['number'] = $custom_number;
                }
                $res = $service_house_new_cashier->addOrder($orderData);
                if($res){
                    $charge_all=['water' => '水费', 'electric' => '电费', 'gas' => '燃气费'];
                    if(isset($charge_all[$charge_type]) && !empty($charge_all[$charge_type])){
                        $user_remarks = '后台'.$charge_all[$charge_type].'缴费操作';
                       (new StorageService())->userBalanceChange($user_info['pigcms_id'],2,$insertData['cost_money'],$system_remarks['remarks'],$user_remarks,$res);
                    }
                    return api_output(0,[],'抄表成功');
                }else{
                    return api_output_error(1001,'服务异常');
                }


            }else{
                return api_output_error(1001,'服务异常');
            }
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
    }

    /**
     * 判断房间是否绑定项目
     * @return \json
     */
    public function getIsBind()
    {
        $room_id = $this->request->post('vacancy_id',0);
        $project_id = $this->request->post('project_id',0);
        if(!$room_id || !$project_id){
            return api_output_error(1001,'缺少必传参数');
        }
        $service_house_new_meter = new HouseNewMeterService();
        try{
            $data = $service_house_new_meter->getIsBind(['project_id'=>$project_id,'vacancy_id'=>$room_id,'is_del'=>1]);
            if($data){
                $res['status'] = 1;
            }else{
                $res['status'] = 0;
            }
            return api_output(0,$res);
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
    }

    /**
     * 抄表记录
     * @author lijie
     * @date_time 2021/07/10
     * @return \json
     */
    public function getMeterReadingRecord()
    {
        $village_id = $this->adminUser['village_id'];
        $page = $this->request->post('page',1);
        $charge_name = $this->request->post('charge_name');
        $project_id = $this->request->post('project_id',0);
        $single_id = $this->request->post('single_id',0);
        $floor_id = $this->request->post('floor_id',0);
        $layer_id = $this->request->post('layer_id',0);
        $room_id = $this->request->post('room_id',0);
        $date_time = $this->request->post('date_time',[]);
        $service_house_new_meter = new HouseNewMeterService();
        $where[] = ['m.village_id','=',$village_id];
        if($project_id){
            $where[] = ['m.project_id','=',$project_id];
        }else{
            if($charge_name)
                $where[] = ['m.charge_name','=',$charge_name];
        }
        if(!empty($room_id) && is_array($room_id)){
            if (isset($room_id[3])){
                $where[]=['m.layer_num','=',$room_id[3]];
            }elseif (isset($room_id[2])){
                $where[]=['m.layer_id','=',$room_id[2]];
            }elseif (isset($room_id[1])){
                $where[]=['m.floor_id','=',$room_id[1]];
            } else{
                $where[]=['m.single_id','=',$room_id[0]];
            }
        }
        if($date_time)
            $where[] = ['m.add_time','between',[strtotime($date_time[0]),strtotime($date_time[1].' 23:23:59')]];
        try{
            $data = $service_house_new_meter->getMeterReadingRecord($where,'m.*,a.realname',$page,10,'m.id DESC');
            $count = $service_house_new_meter->getMeterReadingRecordCount($where);
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        $res['list'] = $data;
        $res['count'] = $count;
        $res['total_limit'] = 10;
        return api_output(0,$res);
    }

    /**
     * 获取上一次抄表止度
     * @author lijie
     * @date_time 2021/07/15
     * @return \json
     */
    public function getLastMeter()
    {
        $project_id = $this->request->post('project_id',0);
        $vacancy_id = $this->request->post('vacancy_id',0);
        $service_house_new_meter = new HouseNewMeterService();
        try{
            $data = $service_house_new_meter->getMeterRecordInfo(['project_id'=>$project_id,'layer_num'=>$vacancy_id],'last_ammeter','id DESC');
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        return api_output(0,$data);
    }

    /**
     * 导出抄表记录
     * @author lijie
     * @date_time 2021/07/15
     * @return \json
     */
    public function printRecordList()
    {
        $village_id = $this->adminUser['village_id'];
        $charge_name = $this->request->post('charge_name');
        $room_id = $this->request->post('room_id',0);
        $date_time = $this->request->post('date_time',[]);
        $service_house_new_meter = new HouseNewMeterService();
        $where[] = ['m.village_id','=',$village_id];
        if($charge_name)
            $where[] = ['m.charge_name','=',$charge_name];
        if(!empty($room_id) && is_array($room_id)){
            if (isset($room_id[3])){
                $where[]=['m.layer_num','=',$room_id[3]];
            }elseif (isset($room_id[2])){
                $where[]=['m.layer_id','=',$room_id[2]];
            }elseif (isset($room_id[1])){
                $where[]=['m.floor_id','=',$room_id[1]];
            } else{
                $where[]=['m.single_id','=',$room_id[0]];
            }
        }
        if($date_time)
            $where[] = ['m.add_time','between',[strtotime($date_time[0]),strtotime($date_time[1])]];
        try{
            $data = $service_house_new_meter->getMeterReadingRecord($where,'m.*,a.realname',0,15,'m.id DESC')->toArray();
            $title = ['楼栋','单元','楼层','房间号', '业主名', '电话', '单价（元）', '倍率', '抄表时间', '起度', '止度', '操作人', '备注'];
            $file_name = '抄表记录'.'.xlsx';
            $res = $service_house_new_meter->saveExcel($data,$title,$file_name);
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        return api_output(0,$res);
    }

    //===============================移动端抄表================================
    public function getFrontMeterProject()
    {
        $room_id = $this->request->post('room_id', 0);
        $service_house_village_user_vacancy = new HouseVillageUserVacancyService();
        $service_house_new_meter = new HouseNewMeterService();
        $service_house_village = new HouseVillageService();
        $service_house_village_single = new HouseVillageSingleService();
        try{
            $room_info = $service_house_village_user_vacancy->getUserVacancyInfo(['pigcms_id' => $room_id], 'usernum,name,phone,single_id,floor_id,layer_id,pigcms_id,village_id');
            $village_id = $room_info['village_id'];
            $room_address = $service_house_village->getSingleFloorRoom($room_info['single_id'],$room_info['floor_id'],$room_info['layer_id'],$room_info['pigcms_id'],$room_info['village_id']);
            $village_info = $service_house_village->getHouseVillageInfo(['village_id'=>$village_id],'village_address,long,lat,village_name');
            $where[] = ['p.village_id','=',$village_id];
            $where[] = ['p.status','=',1];
            $where[] = ['c.charge_type','in',['water','electric','gas']];
            $data = $service_house_new_meter->getMeterProject($where,'p.name as project_name,c.charge_number_name as subject_name,charge_type,p.id as project_id,r.charge_name,r.unit_price,r.rate,r.id as rule_id',0,0,'p.id DESC');
            $next_room = $service_house_village_user_vacancy->getUserVacancyInfo([['pigcms_id','>',$room_id]],'room,single_id,pigcms_id');
            $single_info = $service_house_village_single->getSingleInfo(['id'=>$next_room['single_id']],'single_name');
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        $res['list'] = $data;
        $res['room_info'] = ['name'=>$room_info['name'],'phone'=>$room_info['phone'],'room_address'=>$village_info['village_name'].$room_address];
        $res['village_info'] = $village_info;
        $res['next_room'] = ['next_room'=>$single_info['single_name'].'#'.$next_room['room'],'room_id'=>$next_room['pigcms_id']];
        return api_output(0,$res);
    }

    /**
     * 移动抄表录入
     * @author lijie
     * @date_time 2021/07/16
     * @return \json
     */
    public function frontMeterReadingAdd()
    {
        $uid = $this->_uid;
        $vacancy_id = $this->request->post('room_id', 0);
        $start_ammeter = $this->request->post('start_ammeter',0);
        $last_ammeter = $this->request->post('last_ammeter',0);
        $charge_name = $this->request->post('charge_name','');
        $unit_price = $this->request->post('unit_price',0,'intval');
        $charge_type = $this->request->post('charge_type','');
        $rule_id = $this->request->post('rule_id',0);
        $project_id = $this->request->post('project_id',0);
        $rate = $this->request->post('rate',1);
        $note = $this->request->post('note','');
        $service_house_village_user_vacancy = new HouseVillageUserVacancyService();
        $vacancy_info = $service_house_village_user_vacancy->getUserVacancyInfo(['pigcms_id'=>$vacancy_id],'single_id,floor_id,layer_id,village_id');
        $single_id = $vacancy_info['single_id'];
        $floor_id = $vacancy_info['floor_id'];
        $layer_id = $vacancy_info['layer_id'];
        $village_id = $vacancy_info['village_id'];
        if(!$single_id || !$floor_id || !$layer_id || !$vacancy_id || !$last_ammeter || !$rate || empty($charge_name) || empty($charge_type))
            return api_output_error(1001,'缺少必传参数');
        $insertData['village_id'] = $village_id;
        $insertData['single_id'] = $single_id;
        $insertData['floor_id'] = $floor_id;
        $insertData['layer_id'] = $layer_id;
        $insertData['layer_num'] = $vacancy_id;
        $insertData['charge_name'] = $charge_name;
        $insertData['unit_price'] = $unit_price;
        $insertData['start_ammeter'] = $start_ammeter;
        $insertData['last_ammeter'] = $last_ammeter;
        $insertData['rate'] = $rate;
        $insertData['note'] = $note;
        $insertData['cost_num'] = $last_ammeter-$start_ammeter;
        $insertData['cost_money'] = $insertData['cost_num']*$unit_price*$rate;
        $insertData['add_time'] = time();
        $insertData['project_id'] = $project_id;
        $insertData['role_id'] = $uid?$uid:0;
        $service_house_new_meter = new HouseNewMeterService();
        $service_house_village_user_bind = new HouseVillageUserBindService();
        $service_house_village = new HouseVillageService();
        $service_house_new_cashier = new HouseNewCashierService();
        try{
            $id = $service_house_new_meter->addMeterReading($insertData);
            if($id){
                $user_info = $service_house_village_user_bind->getBindInfo([['vacancy_id','=',$vacancy_id],['status','=',1],['type','in',[0,3]]],'uid,name,phone,pigcms_id,village_id');
                if($user_info){
                    $orderData['uid'] = $user_info['uid'];
                    $orderData['name'] = $user_info['name'];
                    $orderData['phone'] = $user_info['phone'];
                    $orderData['pigcms_id'] = $user_info['pigcms_id'];
                    $village_info = $service_house_village->getHouseVillageInfo(['village_id'=>$user_info['village_id']],'property_id');
                    $orderData['village_id'] = $village_id;
                    $orderData['property_id'] = $village_info['property_id'];
                }
                $orderData['order_type'] = $charge_type;
                $orderData['order_name'] = $charge_name;
                $orderData['room_id'] = $vacancy_id;
                $orderData['total_money'] = $insertData['cost_money'];
                $orderData['modify_money'] = $orderData['total_money'];
                $orderData['project_id'] = $project_id;
                $orderData['rule_id'] = $rule_id;
                $orderData['unit_price'] = $unit_price;
                $orderData['last_ammeter'] = $start_ammeter;
                $orderData['now_ammeter'] = $last_ammeter;
                $orderData['add_time'] = time();
                $res = $service_house_new_cashier->addOrder($orderData);
                if($res)
                    return api_output(0,[],'抄表成功');
                return api_output_error(1001,'服务异常');
            }else{
                return api_output_error(1001,'服务异常');
            }
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
    }

    /**
     * 移动抄表抄表记录
     * @author lijie
     * @date_time 2021/07/10
     * @return \json
     */
    public function getFrontMeterReadingRecord()
    {
        $village_id = $this->request->post('village_id',0);
        $page = $this->request->post('page',1);
        $project_name = $this->request->post('project_name','');
        $date_time = $this->request->post('date_time',[]);
        $service_house_new_meter = new HouseNewMeterService();
        $where[] = ['m.village_id','=',$village_id];
        if($project_name)
            $where[] = ['p.name','=',$project_name];
        if($date_time)
            $where[] = ['m.add_time','between',[strtotime($date_time[0]),strtotime($date_time[1])]];
        try{
            $data = $service_house_new_meter->getMeterReadingRecord($where,'m.*,a.realname,p.name as project_name',$page,15,'m.id DESC');
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        $res['list'] = $data;
        return api_output(0,$res);
    }

    /**
     * 收费项目列表
     * @author lijie
     * @date_time 2021/07/16
     * @return \json
     */
    public function getMeterProjectList()
    {
        $village_id = $this->request->post('village_id',0);
        if(!$village_id)
            return api_output_error(1001,'缺少必传参数village_id');
        $service_house_new_meter = new HouseNewMeterService();
        $where[] = ['p.village_id','=',$village_id];
        $where[] = ['p.status','=',1];
        $where[] = ['c.charge_type','in',['water','electric','gas']];
        try{
            $data = $service_house_new_meter->getMeterProject($where,'p.name as project_name',0,0,'p.id DESC');
            $list[0]['project_name_show'] = '全部';
            $list[0]['project_name'] = '';
            if($data){
                foreach ($data as $k=>$v){
                    $list[$k+1]['project_name'] = $v['project_name'];
                    $list[$k+1]['project_name_show'] = $v['project_name'];
                }
            }
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        return api_output(0,$list);
    }

    /**
     * 导入抄表
     * @return \json
     */
    public function uploadFiles()
    {
        $file = $this->request->file('file');
        if(!$file){
            return api_output_error(1001,'请上传文件');
        }
        try {
            validate(['file' => [
                'fileSize' => 1024 * 1024 * 20,
                'fileExt' => 'xls,xlsx',
            ]])->check(['file' => $file]);

            $fileName = $file->getOriginalName();

            $file_arr = explode(('.'.$file->extension()),$fileName);
            if(count($file_arr)==2)
            {
//                $file_type = $file_arr[1];
                $file_type=$file->extension();
            }else{
                return api_output_error(1001,'请上传有效文件');
            }

            $savename = \think\facade\Filesystem::disk('public_upload')->putFile( 'meter/file',$file);
            if(strpos($savename,"\\") !== false){
                $savename = str_replace('\\','/',$savename);
            }
            $data['url'] = '/upload/'.$savename;
            $data['name'] = $fileName;
            $data['file_type'] = $file_type;
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0, $data, "成功");

    }

    /**
     * 提交抄表表格
     * @return \json
     */
    public function exportMeter()
    {
        $village_id = $this->adminUser['village_id'];
        $uid = $this->_uid;
        $service = new HouseNewMeterService();
        $file = $this->request->post('file');
        $charge_name = $this->request->post('charge_name','');
        if(empty($charge_name)){
            return api_output_error(1001,'缺少必传参数');
        }
        try {
            $savenum = $service->upload($file,$village_id,$uid,$charge_name);
            return api_output(0, $savenum, 'success');
        } catch (\Exception $e) {
            return api_output_error(1003, $e->getMessage());
        }
    }
}