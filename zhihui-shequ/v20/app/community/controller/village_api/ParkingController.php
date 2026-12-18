<?php
/**
 * @author : liukezhu
 * @date : 2021/6/10
 */
namespace app\community\controller\village_api;

use app\community\controller\CommunityBaseController;
use app\community\model\service\HouseMeterService;
use app\community\model\service\HouseNewParkingService;
use app\community\model\service\HouseVillageParkingService;
use app\community\model\service\HouseVillageUserBindService;

class ParkingController extends CommunityBaseController{
  //   public  $adminUser=['village_id'=>50];

    /**
     *
     * @author: 
     * @date : 
     */
    public function getVisitorTmpParkingList(){
        $begin_time = $this->request->param('begin_time');
        $begin_time= !empty($begin_time) ? strtotime($begin_time):0;
        $end_time = $this->request->param('end_time');
        $end_time= !empty($end_time) ? strtotime($end_time.' 23:59:59'):0;
        $page = $this->request->param('page','1','int');
        $village_id = $this->adminUser['village_id'];
        $_string='car_id!="" AND car_id IS NOT NULL ';
        if($begin_time>0 && ($end_time<=0)){
            $_string .=' AND add_time>='.$begin_time;
        }elseif ($end_time>0 && ($begin_time<=0)){
            $_string .=' AND add_time<='.$end_time;
        }elseif ($end_time>0 && $begin_time>0){
            $_string .=' AND add_time>='.$begin_time.' AND add_time<='.$end_time;
        }
        //$whereArr=array('owner_uid'=>0,'is_car'=>1,'owner_bind_id'=>0,'village_id'=>$village_id,'_string'=>$_string);
        $whereStr='owner_uid ="0" AND is_car="1" AND owner_bind_id="0" AND village_id='.$village_id.' AND '.$_string;
        $db_house_visitor_service = new HouseVillageParkingService();
        try{
            $field='id,car_id,visitor_name,visitor_phone,add_time,pass_time,is_car';
            $list = $db_house_visitor_service->getVisitorTmpParkingLists($whereStr,'*',$page,20);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$list);
    }



    /**
     * 添加车库信息
     * @author:zhubaodi
     * @date_time: 2022/3/8 13:31
     */
    public function addParkingGarage(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['garage_num'] = $this->request->post('garage_num');//车库名称
        $data['garage_position'] = $this->request->post('garage_position');//车库地址
        $data['position_count'] = $this->request->post('position_count',0,'intval');//车位总数
        $data['position_month_count'] = $this->request->post('position_month_count',0,'intval');//月租车位数
        $data['add_position_type']=$this->request->post('add_position_type',0,'intval');//是否自动生成车位 1是 2否
        $data['garage_remark'] = $this->request->post('garage_remark','','trim');//备注
        if (!empty($data['add_position_type'])&&$data['add_position_type']==1){
            $data['rule_first'] = $this->request->post('rule_first','','trim');//生成规则的头部设置
            $data['rule_last'] = $this->request->post('rule_last','','trim');//生成规则的尾部设置
            if (empty($data['rule_first'])||empty($data['rule_last'])){
                return api_output_error(1001, '请填写完整的生成规则信息');
            }
        }
        if (empty($data['garage_num'])){
            return api_output_error(1001, '车库名称不能为空');
        }
        if (empty($data['garage_position'])){
            return api_output_error(1001, '车库地址不能为空');
        }
        if (empty($data['position_count'])){
            return api_output_error(1001, '车位总数不能为空');
        }
        if (empty($data['position_month_count'])){
            return api_output_error(1001, '月租车位数不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->addParkingGarage($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }


    /**
     * 添加车库信息
     * @author:zhubaodi
     * @date_time: 2022/3/8 13:31
     */
    public function editParkingGarage(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['garage_id'] = $this->request->post('garage_id',0,'intval');//车库id
        $data['garage_num'] = $this->request->post('garage_num','','trim');//车库名称
        $data['garage_position'] = $this->request->post('garage_position','','trim');//车库地址
        $data['position_count'] = $this->request->post('position_count',0,'intval');//车位总数
        $data['position_month_count'] = $this->request->post('position_month_count',0,'intval');//月租车位数
        $data['garage_remark'] = $this->request->post('garage_remark','','trim');//备注

        if (empty($data['garage_id'])){
            return api_output_error(1001, '车库编号不能为空');
        }
        if (empty($data['garage_num'])){
            return api_output_error(1001, '车库名称不能为空');
        }
        if (empty($data['garage_position'])){
            return api_output_error(1001, '车库地址不能为空');
        }
        if (empty($data['position_count'])){
            return api_output_error(1001, '车位总数不能为空');
        }
        if (empty($data['position_month_count'])){
            return api_output_error(1001, '月租车位数不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->editParkingGarage($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 删除车库信息
     * @author:zhubaodi
     * @date_time: 2022/3/8 13:31
     */
    public function delParkingGarage(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['garage_id'] = $this->request->post('garage_id',0,'intval');//车库id

        if (empty($data['garage_id'])){
            return api_output_error(1001, '车库编号不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->delParkingGarage($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }


    /**
     * 查询车库列表
     * @author:zhubaodi
     * @date_time: 2022/3/9 11:13
     */
    public function getParkGarageList(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['garage_num'] = $this->request->param('garage_name','','trim');//车库名称
        $data['garage_status'] = $this->request->param('garage_status',0,'intval');//车库绑定状态
        $data['page'] = $this->request->param('page',1,'intval');//车库绑定状态
        $data['limit']=20;
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getParkGarageList($data);
        }catch (\Exception $e){
            if (1501==$e->getCode()) {
                $data = [
                    'title' => '提示',
                    'tip' => $e->getMessage() . ',点击前往',
                    'url' => cfg('site_url').'/v20/public/platform/#/village/village.charge.standard/projectList',
                ];
                return api_output(1501, $data);
            }
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }


    /**
     * 查询车库详情
     * @author:zhubaodi
     * @date_time: 2022/3/9 11:13
     */
    public function getParkGarageInfo(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }

        $data['garage_id'] = $this->request->param('garage_id',0,'intval');//车库绑定状态
        if (empty($data['garage_id'])){
            return api_output_error(1001, '车库id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getParkGarageInfo($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 查询车库详情
     * @author:zhubaodi
     * @date_time: 2022/3/9 11:13
     */
    public function getParkConfigInfo(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getParkConfigInfo($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 添加/编辑车场
     * @author:zhubaodi
     * @date_time: 2022/3/8 20:02
     */
    public function addParkConfig(){
        $data['village_id'] = $this->adminUser['village_id'];
        $data['park_versions'] = $this->request->post('park_versions',0,'intval');//是否开启智慧停车功能
        $data['park_show'] = $this->request->post('park_show',0,'intval');//是否展示在用户端车场列表页
        $data['is_park_month_type']=$this->request->post('is_park_month_type',0,'intval');//该小区是否支持月租车
        $data['is_temporary_park_type'] = $this->request->post('is_temporary_park_type');//是否开启储值车功能
        $data['visitor_money'] = $this->request->post('visitor_money','','trim');//是否开启储值车功能
        $data['park_sys_type']=$this->request->post('park_sys_type','','trim');//停车设备类型
        $data['free_park_time'] = $this->request->post('free_park_time',0,'intval');//缴费后免费停留时间(单位：分钟)
        $data['park_position_type']=$this->request->post('park_position_type',0,'intval');//一位多车设置 1：是，0：否
        $data['in_park_type'] = $this->request->post('in_park_type',0,'intval');//是否允许车辆重复进场1：是，0：否
        $data['temp_in_park_type']=$this->request->post('temp_in_park_type',0,'intval');//车位已满是否允许临时车入场 1：是，0：否
        $data['free_open_gate'] = $this->request->post('free_open_gate',0,'intval');//不在场车辆是否免费放行 1：是，0：否
        $data['not_inPark_money']=$this->request->post('not_inPark_money',0,'intval');//不在场车辆放行需交费用

        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
       if (empty($data['park_sys_type'])){
           return api_output_error(1001, '停车设备类型不能为空');
       }
       if ($data['visitor_money']<0){
           return api_output_error(1001, '请正确填写储值车最小储值金额');
       }
        if ($data['park_sys_type'] == "D3") {
            $data['register_type'] = $this->request->post('register_type','','trim');//备注
            $data['register_day'] = $this->request->post('register_day','','trim');//备注
            $data['out_park_time'] = $this->request->post('out_park_time','','trim');//允许重复离场时长（单位：分钟）
            if (!empty($data['register_day'])){
                if ($data['register_day']<0){
                    return api_output_error(1001, '临时车免登记时长请输入正整数');
                }
            }
            if (!empty($data['out_park_time'])){
                if ($data['out_park_time']<0){
                    return api_output_error(1001, '允许重复离场请输入正整数');
                }
                if(floor($data['out_park_time'])!=$data['out_park_time']){
                    return api_output_error(1001, '允许重复离场请输入正整数');
                }
            }
        }elseif ($data['park_sys_type'] == 'D5'){
            $data['d5_url'] = $this->request->post('d5_url');
            $data['d5_name'] = $this->request->post('d5_name');
            $data['d5_pass'] = $this->request->post('d5_pass');
            if(empty($data['d5_url'])){
                return api_output_error(1001, '请输入设备请求url');
            }
            if(empty($data['d5_name'])){
                return api_output_error(1001, '请输入设备账号名');
            }
            if(empty($data['d5_pass'])){
                return api_output_error(1001, '请输入设备账号密码');
            }
        }else {
            $data['comid'] = $this->request->post('comid');
        }
        $data['union_id'] = $this->request->post('union_id');
        $data['ckey'] = $this->request->post('ckey');

        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->addParkConfig($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 添加车位
     * @author:zhubaodi
     * @date_time: 2022/3/9 11:51
     */
    public function addParkPosition(){

        $data['village_id'] = $this->adminUser['village_id'];
        $data['garage_id'] = $this->request->post('garage_id',0,'intval');//车库id
        $data['position_num'] = $this->request->post('position_num','','trim');//车位号
        $data['position_area'] = $this->request->post('position_area','','trim');//车位面积
        $data['position_note'] = $this->request->post('position_note','','trim');//备注
        $data['pigcms_id'] = $this->request->post('pigcms_id','','trim');//是否开启智慧停车功能

        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        if (empty($data['garage_id'])){
            return api_output_error(1001, '请选择车库');
        }
        if (empty($data['position_num'])){
            return api_output_error(1001, '车位号不能为空');
        }
        if (preg_match('/[\x7f-\xff]/', $data['position_num'])) {
            return api_output_error(1001, '车位号不能使用中文');
        }

        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->addParkPosition($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }

        return api_output(0,$res);
    }

    /**
     * 编辑车位
     * @author:zhubaodi
     * @date_time: 2022/3/9 14:48
     */
    public function editParkPosition(){
        $data['village_id'] = $this->adminUser['village_id'];
        $data['position_id'] = $this->request->post('position_id',0,'intval');//车位id
        $data['garage_id'] = $this->request->post('garage_id',0,'intval');//车库id
        $data['position_num'] = $this->request->post('position_num','','trim');//车位号
        $data['position_area'] = $this->request->post('position_area','','trim');//车位面积
        $data['position_note'] = $this->request->post('position_note','','trim');//备注
        $data['pigcms_id'] = $this->request->post('pigcms_id','','trim');//是否开启智慧停车功能
        $data['end_time'] = $this->request->post('end_time','','trim');//是否开启智慧停车功能

        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        if (empty($data['garage_id'])){
            return api_output_error(1001, '请选择车库');
        }
        if (empty($data['position_id'])){
            return api_output_error(1001, '车位id不能为空');
        }
        if (empty($data['position_num'])){
            return api_output_error(1001, '车位号不能为空');
        }
        if (preg_match('/[\x7f-\xff]/', $data['position_num'])) {
            return api_output_error(1001, '车位号不能使用中文');
        }

        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->editParkPosition($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }

        return api_output(0,$res);
    }

    /**
     * 删除车位
     * @author:zhubaodi
     * @date_time: 2022/3/9 14:48
     */
    public function delParkPosition(){
        $data['village_id'] = $this->adminUser['village_id'];
        $data['position_id'] = $this->request->post('position_id',0,'intval');//车位id

        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        if (empty($data['position_id'])){
            return api_output_error(1001, '车位id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->delParkPosition($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }

        return api_output(0,$res);
    }

    /**
     * 批量删除车位
     * @author:zhubaodi
     * @date_time: 2022/3/9 14:48
     */
    public function delAllParkPosition(){
        $data['village_id'] = $this->adminUser['village_id'];
        $data['position_id'] = $this->request->post('position_id','','trim');//车位id

        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        if (empty($data['position_id'])){
            return api_output_error(1001, '车位id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->delParkPosition($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }

        return api_output(0,$res);
    }

    /**
     * 查询车位信息
     * @author:zhubaodi
     * @date_time: 2022/3/9 14:47
     */
    public function getPositionInfo(){
        $data['village_id'] = $this->adminUser['village_id'];
        $data['position_id'] = $this->request->param('position_id',0,'intval');//车位id
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        if (empty($data['position_id'])){
            return api_output_error(1001, '车位id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getPositionInfo($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }

        return api_output(0,$res);
    }

    /**
     * 下拉框查询车库列表信息
     * @author:zhubaodi
     * @date_time: 2022/3/9 15:16
     */
    public function getGarageList(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getGarageList($data['village_id']);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }

        return api_output(0,$res);
    }

    public function getPositionList(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['garage_id'] = $this->request->post('garage_id','','trim');//车库名称
        $data['position_num'] = $this->request->post('position_num','','trim');//车库名称
        $data['position_status'] = $this->request->post('position_status',0,'intval');//车库绑定状态
        $data['position_pattern'] = $this->request->param('position_pattern',0);//1真实车位 2虚拟车位
        $data['page'] = $this->request->post('page',1,'intval');//车库绑定状态
        $data['limit']=20;
        if (empty($data['position_pattern'])){
            $data['position_pattern']=1;
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getPositionList($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 添加车辆页面的信息查询
     * @author:zhubaodi
     * @date_time: 2022/3/9 17:16
     */
    public function getAddCarInfo(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getAddCarInfo($data['village_id']);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    public function getUserInfo(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['value'] = $this->request->param('value','','trim');//车库名称
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getUserInfo($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 添加车辆
     * @author:zhubaodi
     * @date_time: 2022/3/15 16:13
     */
    public function addCar(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['car_type'] = $this->request->post('car_type',0,'intval');//车辆类型
        $data['car_number'] = $this->request->post('car_number','','trim');//车牌号码
        $data['province'] = $this->request->post('province','','trim');//车牌号码 省
        $data['binding_type'] = $this->request->post('binding_type',0,'intval');//绑定对象 1房间 2业主
        $data['relationship'] = $this->request->post('relationship',0,'intval');//与车主关系
        $data['car_position_id'] = $this->request->post('car_position_id','');//车库名称
        $data['garage_id']=$this->request->post('garage_id',0);
        $data['car_position_id_path'] = $this->request->post('car_position_id_path');//车库绑定状态
        $data['car_stop_num'] = $this->request->post('car_stop_num');//车库名称
        $data['car_user_name'] = $this->request->post('car_user_name');//车主姓名
        $data['car_user_phone'] = $this->request->post('car_user_phone');//车主手机号
        $data['room_data'] = $this->request->post('room_data',0,'intval');//绑定房间id
        $data['pigcms_id'] = $this->request->post('pigcms_id',0,'intval');//绑定业主id
        $data['end_time'] = $this->request->post('end_time');//到期时间
        $data['parking_car_type'] = $this->request->post('parking_car_type');//停车卡类
        $data['car_color'] = $this->request->post('car_color');//车辆颜色
        $data['car_brands'] = $this->request->post('car_brands');//品牌型号
        $data['equipment_no'] = $this->request->post('equipment_no');//设备号

       /* if (empty($data['car_type'])){
            return api_output_error(1001, '请选择车辆类型');
        }*/
        if (empty($data['car_number'])){
            return api_output_error(1001, '车牌号码不能为空');
        }
        if (empty($data['garage_id'])){
            return api_output_error(1001, '请选择车库');
        }
        if (empty($data['province'])){
            return api_output_error(1001, '请选择车牌省份');
        }
        if (empty($data['binding_type'])){
            return api_output_error(1001, '请选择绑定对象');
        }
        if (empty($data['relationship'])){
            return api_output_error(1001, '请选择与车主关系');
        }
        if($data['binding_type']==1){
            if (empty($data['room_data'])){
                return api_output_error(1001, '请选择绑定的房间');
            }
        }
        if($data['binding_type']==2){
            if (empty($data['pigcms_id'])){
                return api_output_error(1001, '请选择绑定的业主');
            }
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->addCar($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 编辑车辆
     * @author:zhubaodi
     * @date_time: 2022/3/15 16:13
     */
    public function editCar(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['car_id'] = $this->request->post('car_id');//车辆id
        $data['car_type'] = $this->request->post('car_type');//车辆类型
        $data['car_number'] = $this->request->post('car_number');//车牌号码
        $data['province'] = $this->request->post('province');//车牌号码 省
        $data['binding_type'] = $this->request->post('binding_type',0);//绑定对象 1房间 2业主
        $data['relationship'] = $this->request->post('relationship',0);//与车主关系
        $data['car_position_id'] = $this->request->post('car_position_id');//车库名称
        $data['car_position_id_path'] = $this->request->post('car_position_id_path');//车库绑定状态
        $data['car_stop_num'] = $this->request->post('car_stop_num');//车库名称
        $data['car_user_name'] = $this->request->post('car_user_name');//车主姓名
        $data['car_user_phone'] = $this->request->post('car_user_phone');//车主手机号
        $data['room_data'] = $this->request->post('room_data',0);//绑定房间id
        $data['pigcms_id'] = $this->request->post('pigcms_id',0);//绑定业主id
        $data['end_time'] = $this->request->post('end_time');//到期时间
        $data['parking_car_type'] = $this->request->post('parking_car_type');//停车卡类
        $data['car_color'] = $this->request->post('car_color');//车辆颜色
        $data['car_brands'] = $this->request->post('car_brands');//品牌型号
        $data['equipment_no'] = $this->request->post('equipment_no');//设备号
        $data['examine_status'] = $this->request->post('examine_status');//审核状态
        $data['examine_response'] = $this->request->post('examine_response');//审核说明
        $data['garage_id']=$this->request->post('garage_id',0);

        if (empty($data['car_id'])){
            return api_output_error(1001, '车辆id不能为空');
        }
        if (empty($data['garage_id'])){
            return api_output_error(1001, '请选择车库');
        }
       /* if (empty($data['car_type'])){
            return api_output_error(1001, '请选择车辆类型');
        }*/
        if (empty($data['car_number'])){
            return api_output_error(1001, '车牌号码不能为空');
        }
        if (empty($data['province'])){
            return api_output_error(1001, '请选择车牌省份');
        }
        if (empty($data['binding_type'])){
            return api_output_error(1001, '请选择绑定对象');
        }
        if (empty($data['relationship'])){
            return api_output_error(1001, '请选择与车主关系');
        }
        if($data['binding_type']==1){
            if (empty($data['room_data'])){
                return api_output_error(1001, '请选择绑定的房间');
            }
        }
        if($data['binding_type']==2){
            if (empty($data['pigcms_id'])){
                return api_output_error(1001, '请选择绑定的业主');
            }
        }
        if ($data['examine_status']==2&&$data['examine_response']==0){
            return api_output_error(1001, '请输入审核原因');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->editCar($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 删除车辆
     * @author:zhubaodi
     * @date_time: 2022/3/15 16:13
     */
    public function delCar(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['car_id'] = $this->request->post('car_id');//车辆id
        if (empty($data['car_id'])){
            return api_output_error(1001, '车辆id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->delCar($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    public function delRecordCar(){
        $data=array();
        $data['park_id'] = $this->adminUser['village_id'];
        if (empty($data['park_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['record_id'] = $this->request->post('record_id');//车辆id
        if (empty($data['record_id'])){
            return api_output_error(1001, '车辆记录id不能为空');
        }
        try{
            $db_house_new_parking_service = new HouseNewParkingService();
            $res=$db_house_new_parking_service->delRecordCar($data);
            return api_output(0,$res);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
    }

    /**
     * 查询车辆信息
     * @author:zhubaodi
     * @date_time: 2022/3/15 16:13
     */
    public function getCarInfo(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['car_id'] = $this->request->param('car_id');//车辆id
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getCarInfo($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 查询车辆列表
     * @author:zhubaodi
     * @date_time: 2022/3/9 20:59
     */
    public function getCarlist(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['search_type'] = $this->request->param('search_type','','trim');//筛选项 1车牌号 2使用状态 3车位号
        $data['search_value'] = $this->request->param('search_value','','trim');//筛选项对应值
        $data['page'] = $this->request->param('page',1,'intval');
        $data['limit']=20;
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getCarlist($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 添加停车通道
     * @author:zhubaodi
     * @date_time: 2022/3/10 11:12
     */
    public function addPassage(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['passage_name'] = $this->request->post('passage_name','','trim');//筛选项 1车牌号 2使用状态 3车位号
        $data['channel_number'] = $this->request->post('channel_number','','trim');//筛选项对应值
        $data['device_number'] = $this->request->post('device_number','','trim');//筛选项对应值
        $data['long_lat'] = $this->request->post('long_lat','','trim');//筛选项对应值
        $data['status'] = $this->request->post('status','','trim');//筛选项对应值
        $data['passage_direction'] = $this->request->post('passage_direction','','trim');//筛选项对应值
        $data['passage_label'] = $this->request->post('passage_label','','trim');//筛选项对应值
        $data['passage_area'] = $this->request->post('passage_area','','trim');//筛选项对应值
        $data['area_type'] = $this->request->post('area_type',0,'intval');//筛选项对应值

        if (empty($data['passage_name'])){
            return api_output_error(1001, '通道名称不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->addPassage($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 编辑停车通道
     * @author:zhubaodi
     * @date_time: 2022/3/10 11:12
     */
    public function editPassage(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['id'] = $this->request->post('id');//筛选项 1车牌号 2使用状态 3车位号
        $data['passage_name'] = $this->request->post('passage_name','','trim');//筛选项 1车牌号 2使用状态 3车位号
        $data['channel_number'] = $this->request->post('channel_number','','trim');//筛选项对应值
        $data['device_number'] = $this->request->post('device_number','','trim');//筛选项对应值
        $data['long_lat'] = $this->request->post('long_lat','','trim');//筛选项对应值
        $data['status'] = $this->request->post('status','','trim');//筛选项对应值
        $data['passage_direction'] = $this->request->post('passage_direction','','trim');//筛选项对应值
        $data['passage_label'] = $this->request->post('passage_label','','trim');//筛选项对应值
        $data['passage_area'] = $this->request->post('passage_area','','trim');//筛选项对应值
        $data['area_type'] = $this->request->post('area_type',0,'intval');//筛选项对应值

        if (empty($data['id'])){
            return api_output_error(1002, '通道id不能为空');
        }
        if (empty($data['passage_name'])){
            return api_output_error(1002, '通道名称不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->editPassage($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 删除停车通道
     * @author:zhubaodi
     * @date_time: 2022/3/10 11:12
     */
    public function delPassage(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['id'] = $this->request->param('id');//筛选项 1车牌号 2使用状态 3车位号
        if (empty($data['id'])){
            return api_output_error(1002, '通道id不能为空');
        }

        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->delPassage($data['id']);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }


    /**
     * 查询通道详情
     * @author:zhubaodi
     * @date_time: 2022/3/11 10:52
     */
    public function getPassageInfo(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['id'] = $this->request->param('id',0,'intval');
        if (empty($data['id'])){
            return api_output_error(1001, '车道id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getPassageInfo($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 查询通道列表
     * @author:zhubaodi
     * @date_time: 2022/3/11 10:52
     */
    public function getPassageList(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['garage_id'] = $this->request->param('garage_id',0,'intval');
        $data['page'] = $this->request->param('page',1,'intval');
        $data['limit']=20;
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getPassageList($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 获取通道二维码
     * @author:zhubaodi
     * @date_time: 2022/3/11 11:14
     */
     public function getQrcodePassage(){
         $data['village_id'] = $this->adminUser['village_id'];
         if (empty($data['village_id'])){
             return api_output_error(1002, '请先登录小区后台');
         }
         $data['passage_id'] = $this->request->param('passage_id',0,'intval');
         if (empty($data['passage_id'])){
             return api_output_error(1001, '通道编号不能为空');
         }
         $db_house_new_parking_service = new HouseNewParkingService();
         try{
             $res = $db_house_new_parking_service->getQrcodePassage($data);
         }catch (\Exception $e){
             return api_output_error(-1, $e->getMessage());
         }
         return api_output(0,$res);
     }

    /**
     * 获取预付二维码
     * @author:zhubaodi
     * @date_time: 2022/3/11 11:14
     */
    public function getQrcodeSpread(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getQrcodeSpread($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 优惠券二维码
     * @author:zhubaodi
     * @date_time: 2022/3/11 11:14
     */
    public function getQrcodeCoupons(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['coupons_id'] = $this->request->param('coupons_id',0,'intval');
        if (empty($data['coupons_id'])){
            return api_output_error(1001, '优惠券id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getQrcodeCoupons($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 店铺管理二维码
     * @author:zhubaodi
     * @date_time: 2022/3/11 11:14
     */
    public function getQrcodeShop(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['m_id'] = $this->request->param('m_id',0,'intval');
        if (empty($data['m_id'])){
            return api_output_error(1001, '店铺id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getQrcodeShop($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 添加标签分类
     * @author:zhubaodi
     * @date_time: 2022/3/10 14:55
     */
    public function addLabelCat(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['cat_function'] = $this->request->post('cat_function','','trim');//关联功能
        $data['cat_name'] = $this->request->post('cat_name','','trim');//分类名称
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->addLabelCat($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 移动/编辑标签分类
     * @author:zhubaodi
     * @date_time: 2022/3/10 14:55
     */
    public function editLabelCat(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['cat_function'] = $this->request->post('cat_function','','trim');//关联功能
        $data['cat_name'] = $this->request->post('cat_name','','trim');//分类名称
        $data['cat_id'] = $this->request->post('cat_id',0,'intval');//分类id
        if ($data['cat_id']==99999){
            return api_output_error(1001, '当前分类不能编辑');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->editLabelCat($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 移动/编辑标签分类
     * @author:zhubaodi
     * @date_time: 2022/3/10 14:55
     */
    public function getLabelCatInfo(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['cat_id'] = $this->request->param('cat_id',0,'intval');//分类id
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getLabelCatInfo($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 删除标签分类
     * @author:zhubaodi
     * @date_time: 2022/3/10 14:56
     */
    public function delLabelCat(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['cat_id'] = $this->request->param('cat_id',0,'intval');//分类id
        if (empty($data['cat_id'])){
            return api_output_error(1001, '分类id不能为空');
        }

        if ($data['cat_id']==99999){
            return api_output_error(1001, '当前分类不能删除');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->delLabelCat($data['cat_id']);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }


    /**
     *添加标签
     * @author:zhubaodi
     * @date_time: 2022/3/10 15:17
     */
    public function addLabel(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['cat_id'] = $this->request->post('cat_id');//分类id
        $data['label_name'] = $this->request->post('label_name','','trim');//标签名称
        if (empty($data['label_name'])){
            return api_output_error(1001, '标签名称不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->addLabel($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 编辑标签
     * @author:zhubaodi
     * @date_time: 2022/3/10 15:17
     */
    public function editLabel(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['cat_id'] = $this->request->post('cat_id');//分类id
        $data['label_id'] = $this->request->post('label_id');//标签id
        $data['label_name'] = $this->request->post('label_name','','trim');//标签名称
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->editLabel($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 移动标签
     * @author:zhubaodi
     * @date_time: 2022/3/10 15:17
     */
    public function moveLabel(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['cat_id'] = $this->request->param('cat_id');//分类id
        $data['label_id'] = $this->request->param('label_id');//标签id
        if (empty($data['cat_id'])){
            return api_output_error(1001, '分类id不能空');
        }
        if (empty($data['label_id'])){
            return api_output_error(1001, '标签id不能空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->moveLabel($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 删除标签分类
     * @author:zhubaodi
     * @date_time: 2022/3/10 14:56
     */
    public function delLabel(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['label_id'] = $this->request->param('label_id',0,'intval');//标签id
        if (empty($data['label_id'])){
            return api_output_error(1001, '标签id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->delLabel($data['label_id']);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 批量删除标签
     * @author:zhubaodi
     * @date_time: 2022/3/10 14:56
     */
    public function delAllLabel(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['label_id'] = $this->request->param('label_id','','trim');//标签id
        if (empty($data['label_id'])){
            return api_output_error(1001, '标签id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->delLabel($data['label_id']);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }


    /**
     * 查询标签分类列表
     * @author:zhubaodi
     * @date_time: 2022/3/10 15:18
     */
    public function getLabelCatList(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getLabelCatList($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 查询标签分类列表
     * @author:zhubaodi
     * @date_time: 2022/3/10 15:18
     */
    public function getLabelCatsList(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getLabelCatsList($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 查询标签列表
     * @author:zhubaodi
     * @date_time: 2022/3/10 15:18
     */
    public function getLabelList(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['cat_id'] = $this->request->param('cat_id',0,'intval');
        $data['page'] = $this->request->param('page',1,'intval');
        $data['limit']=20;
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getLabelList($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 查询标签列表
     * @author:zhubaodi
     * @date_time: 2022/3/10 15:18
     */
    public function getLabelInfo(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['label_id'] = $this->request->param('label_id',0,'intval');
        if (empty($data['label_id'])){
            return api_output_error(1002, '标签id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getLabelInfo($data['label_id']);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 添加免费车
     * @author:zhubaodi
     * @date_time: 2022/3/10 16:09
     */
    public function addFreeCar(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['park_type'] = $this->request->post('park_type',0,'intval');//车牌类型
        $data['first_name'] = $this->request->post('first_name','','trim');//车牌开头包含
        $data['last_name'] = $this->request->post('last_name','','trim');//车牌结尾包含
        $data['free_park'] = $this->request->post('free_park','','trim');//完整车牌号
        if (empty($data['park_type'])){
            return api_output_error(1001, '请先选择车牌类型');
        }
        if (empty( $data['first_name'])&&empty( $data['last_name'])&&empty( $data['free_park'])){
            return api_output_error(1001, '请输入车牌信息');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->addFreeCar($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 编辑免费车
     * @author:zhubaodi
     * @date_time: 2022/3/10 16:09
     */
    public function editFreeCar(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['id'] = $this->request->post('free_id');
        $data['park_type'] = $this->request->post('park_type');//车牌类型
        $data['first_name'] = $this->request->post('first_name');//车牌开头包含
        $data['last_name'] = $this->request->post('last_name');//车牌结尾包含
        $data['free_park'] = $this->request->post('free_park');//完整车牌号
        if (empty($data['park_type'])){
            return api_output_error(1001, '请先选择车牌类型');
        }
        if (empty($data['id'])){
            return api_output_error(1001, '免费车id不能为空');
        }

        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->editFreeCar($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }


    /**
     * 删除免费车
     * @author:zhubaodi
     * @date_time: 2022/3/10 14:56
     */
    public function delFreeCar(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['free_id'] = $this->request->param('free_id',0,'intval');//标签id
        if (empty($data['free_id'])){
            return api_output_error(1001, '免费车id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->delFreeCar($data['free_id']);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 查询免费车详情
     * @author:zhubaodi
     * @date_time: 2022/3/10 16:28
     */
    public function getFreeCarInfo(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['free_id'] = $this->request->param('free_id',0,'intval');//标签id
        if (empty($data['free_id'])){
            return api_output_error(1001, '免费车id不能为空');
        }

        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getFreeCarInfo($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 查询免费车列表
     * @author:zhubaodi
     * @date_time: 2022/3/10 16:28
     */
    public function getFreeCar(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['park_type'] = $this->request->param('park_type');//车牌类型
        $data['free_park'] = $this->request->param('free_name');//完整车牌号
        $data['page'] = $this->request->param('page',1,'intval');
        $data['limit']=20;
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getFreeCar($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }


    /**
     * 添加黑名单
     * @author:zhubaodi
     * @date_time: 2022/3/10 16:09
     */
    public function addBlackCar(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['user_name'] = $this->request->post('user_name','','trim');//车牌类型
        $data['phone'] = $this->request->post('phone','','trim');//车牌类型
        $data['car_number'] = $this->request->post('car_number','','trim');//车牌类型
        $data['city_arr']=$this->request->post('city_arr','','trim');//车牌类型
        $data['remark']=$this->request->post('remark','','trim');//车牌类型
        if (empty($data['city_arr'])||empty($data['car_number'] )){
            return api_output_error(1001, '车牌号不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->addBlackCar($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 编辑黑名单
     * @author:zhubaodi
     * @date_time: 2022/3/10 16:09
     */
    public function editBlackCar(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['id'] = $this->request->post('black_id');
        $data['user_name'] = $this->request->post('user_name');//车牌类型
        $data['phone'] = $this->request->post('phone');//车牌类型
        $data['car_number'] = $this->request->post('car_number');//车牌类型
        $data['city_arr']=$this->request->post('city_arr');//车牌类型
        $data['remark']=$this->request->post('remark');//车牌类型
        if (empty($data['city_arr'])||empty($data['car_number'] )){
            return api_output_error(1001, '车牌号不能为空');
        }

        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->editBlackCar($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }


    /**
     * 删除黑名单
     * @author:zhubaodi
     * @date_time: 2022/3/10 14:56
     */
    public function delBlackCar(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['black_id'] = $this->request->param('black_id',0,'intval');//标签id
        if (empty($data['black_id'])){
            return api_output_error(1001, '免费车id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->delBlackCar($data['black_id']);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 查询黑名单列表
     * @author:zhubaodi
     * @date_time: 2022/3/10 16:28
     */
    public function getBlackCar(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['car_number'] = $this->request->param('car_number','','trim');
        $data['user_name'] = $this->request->param('user_name','','trim');
        $data['page'] = $this->request->param('page',1,'intval');
        $data['limit']=20;
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getBlackCar($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 查询黑名单详情
     * @author:zhubaodi
     * @date_time: 2022/3/10 16:28
     */
    public function getBlackCarInfo(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['black_id'] = $this->request->param('black_id',0,'intval');//标签id
        if (empty($data['black_id'])){
            return api_output_error(1001, '免费车id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getBlackCarInfo($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }
    /**
     * 根据店铺名称搜索店铺列表
     * @author:zhubaodi
     * @date_time: 2022/3/11 13:35
     */
    public function shop_search(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['m_name'] = $this->request->param('m_name');//标签id
        /*if (empty($data['m_name'])){
            return api_output_error(1001, '店铺名称不能为空');
        }*/
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->shop_search($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 添加店铺
     * @author:zhubaodi
     * @date_time: 2022/3/16 10:51
     */
    public function add_park_shop(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['m_name'] = $this->request->post('m_name');//标签id
        $data['bind_m_id'] = $this->request->post('bind_m_id');//标签id
        $data['type'] = $this->request->post('type');//标签id
        $data['remark'] = $this->request->post('remark');//标签id
        if (empty($data['m_name'])){
            return api_output_error(1001, '店铺名称不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->add_park_shop($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    public function edit_park_shop(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['m_name'] = $this->request->post('m_name');//标签id
        $data['bind_m_id'] = $this->request->post('bind_m_id');//标签id
        $data['type'] = $this->request->post('type');//标签id
        $data['remark'] = $this->request->post('remark');//标签id
        $data['m_id'] = $this->request->post('m_id');//标签id
        if (empty($data['m_id'])){
            return api_output_error(1001, '店铺id不能为空');
        }
        if (empty($data['m_name'])){
            return api_output_error(1001, '店铺名称不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->edit_park_shop($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    public function del_park_shop(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['m_id'] = $this->request->param('m_id');//标签id
        if (empty($data['m_id'])){
            return api_output_error(1001, '店铺id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->del_park_shop($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    public function getParkShopList(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['date'] = $this->request->param('date');
        $data['m_name'] = $this->request->param('m_name');
        $data['page'] = $this->request->param('page',1,'intval');
        $data['limit']=20;
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getParkShopList($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);

    }

    public function getParkShopInfo(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['m_id'] = $this->request->param('m_id');//标签id
        if (empty($data['m_id'])){
            return api_output_error(1001, '店铺id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getParkShopInfo($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 添加优惠券
     * @author:zhubaodi
     * @date_time: 2022/3/11 15:14
     */
    public function add_park_coupons(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['c_title'] = $this->request->post('c_title','','trim');//标签id
        $data['c_price'] = $this->request->post('c_price',0,'intval');//标签id
        $data['c_free_price'] = $this->request->post('c_free_price',0,'intval');//标签id
        $data['status'] = $this->request->post('status',0,'intval');//标签id
        $data['remark'] = $this->request->post('remark','','trim');//标签id remark
        if (!$data['c_title']) {
            return api_output_error(1001, '请填写优惠券名称');
        }
        if (!$data['c_price']) {
            return api_output_error(1001, '请填写优惠券价格');
        }
        if (!$data['c_free_price']) {
            return api_output_error(1001, '请填写每一次停车免费金额');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->add_park_coupons($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 编辑优惠券
     * @author:zhubaodi
     * @date_time: 2022/3/11 15:14
     */
    public function edit_park_coupons(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['c_id'] = $this->request->post('c_id');//标签id
        $data['c_title'] = $this->request->post('c_title');//标签id
        $data['c_price'] = $this->request->post('c_price');//标签id
        $data['c_free_price'] = $this->request->post('c_free_price');//标签id
        $data['status'] = $this->request->post('status');//标签id
        $data['remark'] = $this->request->post('remark');//标签id remark
        if (!$data['c_id']) {
            return api_output_error(1001, '优惠券id不能为空');
        }
        if (!$data['c_title']) {
            return api_output_error(1001, '请填写优惠券名称');
        }
        if (!$data['c_price']) {
            return api_output_error(1001, '请填写优惠券价格');
        }
        if (!$data['c_free_price']) {
            return api_output_error(1001, '请填写每一次停车免费金额');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->edit_park_coupons($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 删除优惠券
     * @author:zhubaodi
     * @date_time: 2022/3/11 15:14
     */
    public function del_park_coupons(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['c_id'] = $this->request->param('c_id');//标签id
        if (!$data['c_id']) {
            return api_output_error(1001, '优惠券id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->del_park_coupons($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 查询优惠券详情
     * @author:zhubaodi
     * @date_time: 2022/3/11 15:14
     */
    public function get_park_coupons_info(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['c_id'] = $this->request->param('c_id');//标签id
        if (!$data['c_id']) {
            return api_output_error(1001, '优惠券id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->get_park_coupons_info($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 查询优惠券列表
     * @author:zhubaodi
     * @date_time: 2022/3/11 15:14
     */
    public function getParkCouponsList(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['date'] = $this->request->param('date');
        $data['c_title'] = $this->request->param('c_title');
        $data['page'] = $this->request->param('page',0,'intval');
        $data['limit']=20;
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getParkCouponsList($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);

    }

    /**
     * 查询优惠券列表
     * @author:zhubaodi
     * @date_time: 2022/3/11 15:14
     */
    public function getParkCouponsLists(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['date'] = $this->request->param('date');
        $data['c_title'] = $this->request->param('c_title');
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getParkCouponsLists($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);

    }

    /**
     * 添加店铺优惠券信息
     * @author:zhubaodi
     * @date_time: 2022/3/11 15:14
     */
    public function add_park_shop_coupons(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['cid'] = $this->request->post('cid',0,'intval');//标签id
        $data['mid'] = $this->request->post('mid',0,'intval');//标签id
        $data['status'] = $this->request->post('status',0,'intval');//标签id
        $data['free_money'] = $this->request->post('free_money','','trim');//标签id
        $data['num'] = $this->request->post('num',0,'intval');//标签id
        $data['receivable_money'] = $this->request->post('receivable_money','','trim');//标签id
        $data['paid_money'] = $this->request->post('paid_money','','trim');//标签id
        $data['remark'] = $this->request->post('remark','','trim');//标签id
        if (empty($data['cid'])) {
            return api_output_error(1001, '请选择优惠券');
        }
        if (empty($data['free_money'])) {
            return api_output_error(1001, '每次停车免费金额异常');
        }
        if (empty($data['num'])) {
            return api_output_error(1001, '请输入添加数量');
        }
        if ($data['num']<0) {
            return api_output_error(1001, '请正确输入添加数量');
        }
        if (empty($data['receivable_money'])) {
            return api_output_error(1001, '请输入应收金额');
        }
        if ($data['receivable_money']<0) {
            return api_output_error(1001, '请正确输入应收金额');
        }
        if (empty($data['paid_money'])) {
            return api_output_error(1001, '请输入实付金额');
        }
        if ($data['paid_money']<0) {
            return api_output_error(1001, '请正确输入实付金额');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->add_park_shop_coupons($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 查询店铺优惠券列表信息
     * @author:zhubaodi
     * @date_time: 2022/3/11 15:14
     */
    public function getShopCouponsList(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['m_id'] = $this->request->param('m_id');//标签id
        $data['page'] = $this->request->param('page',1,'intval');//标签id
        $data['limit']=10;
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getShopCouponsList($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 优惠券购买记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getPayCouponsList(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['date'] = $this->request->param('date');//标签id
        $data['param'] = $this->request->param('param');//标签id
        $data['title'] = $this->request->param('title');//标签id
        $data['page'] = $this->request->param('page',1,'intval');//标签id
        $data['limit']=10;
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getPayCouponsList($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }


    /**
     * 优惠券领取记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getReceiveCouponsList(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['coupons_id'] = $this->request->param('coupons_id');//标签id
        if (empty($data['coupons_id'])){
            return api_output_error(1001, '店铺优惠券id不能为空');
        }
        $data['page'] = $this->request->param('page',1,'intval');//标签id
        $data['limit']=10;
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getReceiveCouponsList($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 在场车辆记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getInParkList(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['param'] = $this->request->param('param');//标签id 1车主姓名 2车主手机号 3车牌号
        $data['value'] = $this->request->param('value');//标签id
        $data['date'] = $this->request->param('date');//标签id
        $data['page'] = $this->request->param('page');//标签id
        $data['limit'] =20;
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getInParkList($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 在场车辆详情
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getInParkInfo(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['record_id'] = $this->request->param('record_id');//标签id
        if (empty($data['record_id'])){
            return api_output_error(1001, '纪录id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getCarInParkInfo($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 在场车辆详情
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function editInParkInfo(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['record_id'] = $this->request->param('record_id');//标签id
        if (empty($data['record_id'])){
            return api_output_error(1001, '纪录id不能为空');
        }
        $data['car_number'] = $this->request->param('car_number');//标签id
        if (empty($data['car_number'])){
            return api_output_error(1001, '车牌号不能为空');
        }
        $data['user_phone'] = $this->request->param('user_phone');//标签id
       /* if (empty($data['user_phone'])){
            return api_output_error(1001, '车主手机号不能为空');
        }*/
        $data['accessTime'] = $this->request->param('accessTime');//标签id
        if (empty($data['accessTime'])){
            return api_output_error(1001, '车辆入场时间不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->editInParkInfo($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 月租车进出记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getMonthParkList(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['param'] = $this->request->param('param');//标签id
        $data['value'] = $this->request->param('value');//标签id
        $data['date'] = $this->request->param('date');//标签id
        $data['page'] = $this->request->param('page');//标签id
        $data['limit'] =20;
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getMonthParkList($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 月租车进出详情
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getMonthParkInfo(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['record_id'] = $this->request->param('record_id');//标签id
        if (empty($data['record_id'])){
            return api_output_error(1001, '纪录id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getMonthParkInfo($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }


    /**
     * 临时车进出记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getTempParkList(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['param'] = $this->request->param('param');//标签id
        $data['value'] = $this->request->param('value');//标签id
        $data['date'] = $this->request->param('date');//标签id
        $data['page'] = $this->request->param('page');//标签id
        $data['place_type'] = $this->request->param('place_type');//1车场名称 2车道名称
        $data['place_type'] = !empty($data['place_type']) ? intval($data['place_type']):0;
        $data['place_value'] = $this->request->param('place_value');//车场 或 车道 名称值
        $data['place_value'] = !empty($data['place_value']) ? htmlspecialchars($data['place_value'],ENT_QUOTES):'';
        $data['limit'] =20;
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getTempParkList($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 临时车进出详情
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getTempParkInfo(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['record_id'] = $this->request->param('record_id');//标签id
        if (empty($data['record_id'])){
            return api_output_error(1001, '纪录id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getTempParkInfo($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }
    /**
     * 手动开闸记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getOpenGateList(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['param'] = $this->request->param('param');//标签id
        $data['value'] = $this->request->param('value');//标签id
        $data['date'] = $this->request->param('date');//标签id
        $data['page'] = $this->request->param('page');//标签id
        $data['limit'] =20;
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getOpenGateList($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 手动开闸详情
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getOpenGateInfo(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['record_id'] = $this->request->param('record_id');//标签id
        if (empty($data['record_id'])){
            return api_output_error(1001, '纪录id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getTempParkInfo($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 不在场车辆记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */

    public function getOutParkList(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['param'] = $this->request->param('param');//标签id
        $data['value'] = $this->request->param('value');//标签id
        $data['date'] = $this->request->param('date');//标签id
        $data['page'] = $this->request->param('page');//标签id
        $data['limit'] =20;
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getOutParkList($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 不在场车辆详情
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getOutParkInfo(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['record_id'] = $this->request->param('record_id');//标签id
        if (empty($data['record_id'])){
            return api_output_error(1001, '纪录id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getOutParkInfo($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 给不在场车辆打标签
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function editOutParkInfo(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['record_id'] = $this->request->param('record_id');//标签id
        $data['label_id'] = $this->request->param('label_id');//标签id
        if (empty($data['record_id'])){
            return api_output_error(1001, '纪录id不能为空');
        }
        if (empty($data['label_id'])){
            return api_output_error(1001, '标签id不能为空');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->editOutParkInfo($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 电瓶车出入记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getElectricParkList(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['param'] = $this->request->param('param');//标签id
        $data['value'] = $this->request->param('value');//标签id
        $data['date'] = $this->request->param('date');//标签id
        $data['page'] = $this->request->param('page');//标签id
        $data['limit'] =20;
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getElectricParkList($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }
    /**
     * 储值车出入记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getTemporaryParkList(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['param'] = $this->request->param('param');//标签id
        $data['value'] = $this->request->param('value');//标签id
        $data['date'] = $this->request->param('date');//标签id
        $data['page'] = $this->request->param('page');//标签id
        $data['limit'] =20;
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getTemporaryParkList($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }
    /**
     * 储值车充值记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getTemporaryPayList(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['param'] = $this->request->param('param');//标签id
        $data['value'] = $this->request->param('value');//标签id
        $data['date'] = $this->request->param('date');//标签id
        $data['page'] = $this->request->param('page');//标签id
        $data['limit'] =20;
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getTemporaryPayList($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    public function getParkType(){
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getParkType();
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    public function getParkProvice(){
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getParkProvice();
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 导入车位
     * @author:zhubaodi
     * @date_time: 2022/3/19 15:49
     */
    public function uplodePosition(){
        $data['village_id'] = $this->request->param('village_id');//标签id
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        $file = $this->request->file('file');

       //  $upload_dir = $this->request->param('upload_dir');
        $upload_dir='park/file';
        try {
            $savenum = $db_house_new_parking_service->uplodePosition( $data['village_id'],$file, $upload_dir);
            return api_output(0, $savenum, 'success');
        } catch (\Exception $e) {
            return api_output_error(1003, $e->getMessage());
        }

    }

    /**
     * 导出车位
     * @author:zhubaodi
     * @date_time: 2022/3/19 15:49
     */
    public function downPosition(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['garage_id'] = $this->request->post('garage_id','','trim');//车库名称
        $data['position_num'] = $this->request->post('position_num','','trim');//车库名称
        $data['position_status'] = $this->request->post('position_status',0,'intval');//车库绑定状态
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->downPosition($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 导入文件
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

            $file_arr = explode('.',$fileName);
            if(count($file_arr)==2)
            {
                $file_type = $file_arr[1];
            }else{
                return api_output_error(1001,'请上传有效文件');
            }

            $savename = \think\facade\Filesystem::disk('public_upload')->putFile( 'park/file',$file);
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

     * 导入车辆
     * @author:zhubaodi
     * @date_time: 2022/3/19 15:49
     */
    public function uplodeCar(){
      //   $data['village_id'] = $this->adminUser['village_id'];
        $data['village_id'] = $this->request->param('village_id');//标签id
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        $file = $this->request->file('file');

        if(!$file){
            return api_output_error(1001,'请上传文件');
        }
      //   $upload_dir = $this->request->param('upload_dir');
        $upload_dir='park/file';

        try {
            $savenum = $db_house_new_parking_service->uplodeCar( $data['village_id'],$file, $upload_dir);
            return api_output(0, $savenum, 'success');
        } catch (\Exception $e) {
            return api_output_error(1003, $e->getMessage());
        }
    }

    /**
     * 导出车辆
     * @author:zhubaodi
     * @date_time: 2022/3/19 15:49
     */
    public function downCar(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['search_type'] = $this->request->param('search_type','','trim');//筛选项 1车牌号 2使用状态 3车位号
        $data['search_value'] = $this->request->param('search_value','','trim');//筛选项对应值
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->downCar($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }


    public function getParkConfig(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getParkConfig();
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    public function getLabelFunction(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getLabelFunction();
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 查询归属区域
     * @author:zhubaodi
     * @date_time: 2022/3/23 16:48
     */
    public function getAreaList(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getAreaList($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }


    /**
     * 查询不在场标签
     * @author:zhubaodi
     * @date_time: 2022/4/21 18:53
     */
    public function getParkLabelList(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['cat_function'] = 'outPark';
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getParkLabelList($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 查询车道标签
     * @author:zhubaodi
     * @date_time: 2022/4/21 18:53
     */
    public function getPassageLabelList(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['cat_function'] = 'passage';
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->getParkLabelList($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }


    /**
     * 导出在场车辆记录
     * @author:zhubaodi
     * @date_time: 2022/3/19 15:49
     */
    public function downInPark(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['param'] = $this->request->param('param');//标签id
        $data['value'] = $this->request->param('value');//标签id
        $data['date'] = $this->request->param('date');//标签id
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->downInPark($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 导出月租车进出记录
     * @author:zhubaodi
     * @date_time: 2022/3/19 15:49
     */
    public function downMonthPark(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['param'] = $this->request->param('param');//标签id
        $data['value'] = $this->request->param('value');//标签id
        $data['date'] = $this->request->param('date');//标签id
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->downMonthPark($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 导出临时车进出记录
     * @author:zhubaodi
     * @date_time: 2022/3/19 15:49
     */
    public function downTempPark(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['param'] = $this->request->param('param');//标签id
        $data['value'] = $this->request->param('value');//标签id
        $data['date'] = $this->request->param('date');//标签id
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->downTempPark($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 导出手动开闸记录
     * @author:zhubaodi
     * @date_time: 2022/3/19 15:49
     */
    public function downOpenGate(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['param'] = $this->request->param('param');//标签id
        $data['value'] = $this->request->param('value');//标签id
        $data['date'] = $this->request->param('date');//标签id
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->downOpenGate($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 导出不在场车辆记录
     * @author:zhubaodi
     * @date_time: 2022/3/19 15:49
     */
    public function downOutPark(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $data['param'] = $this->request->param('param');//标签id
        $data['value'] = $this->request->param('value');//标签id
        $data['date'] = $this->request->param('date');//标签id
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->downOutPark($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 导出车位模板
     * @author:zhubaodi
     * @date_time: 2022/3/19 15:49
     */
    public function downPositionModel(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->downPositionModel();
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 导出车辆模板
     * @author:zhubaodi
     * @date_time: 2022/3/19 15:49
     */
    public function downCarModel(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->downCarModel();
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }

    /**
     * 智慧停车场批量同步
     * @author:zhubaodi
     * @date_time: 2022/3/19 15:49
     */
    public function sysParkCarDevice(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录小区后台');
        }
        $db_house_new_parking_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_parking_service->sysParkCarDevice($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }


    /**
     * 获取语音配置内容
     * @author:zhubaodi
     * @date_time: 2022/4/15 13:12
     */
    public function getVoiceSet(){
        $village_id = $this->adminUser['village_id'];
        $passage_id = $this->request->param('passage_id',0);
        if (empty($village_id)){
            return api_output_error(1002, '请先登录');
        }
        if (empty($passage_id)){
            return api_output_error(1001, '通道id不能为空');
        }
        $db_house_visitor_service = new HouseVillageParkingService();
        try{
            $list = $db_house_visitor_service->getVoiceSet($village_id,$passage_id);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$list);
    }

    /**
     * 获取显屏配置内容
     * @author:zhubaodi
     * @date_time: 2022/4/15 13:12
     */
    public function getScreenSet(){
        $village_id = $this->adminUser['village_id'];
        $passage_id = $this->request->param('passage_id',0);
        if (empty($village_id)){
            return api_output_error(1002, '请先登录');
        }
        if (empty($passage_id)){
            return api_output_error(1001, '通道id不能为空');
        }
        $db_house_visitor_service = new HouseVillageParkingService();
        try{
            $list = $db_house_visitor_service->getScreenSet($village_id,$passage_id);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$list);
    }

    /**
     * 获取显屏配置内容
     * @author:zhubaodi
     * @date_time: 2022/4/15 13:12
     */
    public function setVoiceSet(){
        $village_id = $this->adminUser['village_id'];
        $passage_id = $this->request->param('passage_id',0);
        $temp_id = $this->request->param('temp_id',0);
        $mouth_id = $this->request->param('mouth_id',0);
        if (empty($village_id)){
            return api_output_error(1002, '请先登录');
        }
        if (empty($passage_id)){
            return api_output_error(1001, '通道id不能为空');
        }
        $db_house_visitor_service = new HouseVillageParkingService();
        try{
            $list = $db_house_visitor_service->setVoiceSet($village_id,$passage_id,$temp_id,$mouth_id);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$list);
    }

    /**
     * 设置显屏配置内容
     * @author:zhubaodi
     * @date_time: 2022/4/15 13:12
     */
    public function setScreenSet(){
        $village_id = $this->adminUser['village_id'];
        $passage_id = $this->request->param('passage_id',0);
        $content = $this->request->param('content','');
        if (empty($village_id)){
            return api_output_error(1002, '请先登录');
        }
        if (empty($passage_id)){
            return api_output_error(1001, '通道id不能为空');
        }
        $db_house_visitor_service = new HouseVillageParkingService();
        try{
            $list = $db_house_visitor_service->setScreenSet($village_id,$passage_id,$content);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$list);
    }

    /**
     * 手动抬竿
     * @author:zhubaodi
     * @date_time: 2022/4/15 13:12
     */
    public function open_gate(){
        $data['village_id'] = $this->adminUser['village_id'];
        $data['id'] = $this->request->param('id',0);
        $data['car_number'] = $this->request->param('car_number','','trim');
        $data['open_type'] = $this->request->param('open_type',0);
        $data['pay_type'] = $this->request->param('pay_type',0);
        $data['park_time'] = $this->request->param('park_time','','trim');
        $data['price'] = $this->request->param('price',0);

        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录');
        }
        if (empty($data['id'])){
            return api_output_error(1001, '通道id不能为空');
        }
        if (empty($data['car_number'])){
            return api_output_error(1001, '车牌号不能为空');
        }
        if($data['open_type']==1) {
            if (empty($data['park_time'])) {
                return api_output_error(1001, '停车时长不能为空');
            }
            if ($data['park_time'] < 0) {
                return api_output_error(1001, '停车时长不能小于0');
            }
            if (floor($data['park_time']) != $data['park_time']) {
                return api_output_error(1001, '停车时长请输入正整数');
            }
            if (empty($data['price'])) {
                return api_output_error(1001, '停车费用不能为空');
            }
            if ($data['price'] < 0) {
                return api_output_error(1001, '停车费用不能小于0');
            }
        }else{
            $data['price']=0;
            $data['park_time']=0;
        }
        $db_house_visitor_service = new HouseNewParkingService();
        try{
            $list = $db_house_visitor_service->open_gate($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$list);
    }

    /**
     * 手动抬竿
     * @author:zhubaodi
     * @date_time: 2022/4/15 13:12
     */
    public function test1(){
        $data['serialno']='277c9082-75128b22';
        $db_house_visitor_service = new HouseVillageParkingService();
        try{
            $list = $db_house_visitor_service->open_gate($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$list);
    }


    /**
     * 根据车库id查询车位列表
     * @author:zhubaodi
     * @date_time: 2022/4/15 13:12
     */
    public function getPositionLists(){
        $data['village_id'] = $this->adminUser['village_id'];
        $data['garage_id'] = $this->request->param('garage_id',0);

        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录');
        }
        if (empty($data['garage_id'])){
            return api_output_error(1001, '车库id不能为空');
        }
        $db_house_visitor_service = new HouseNewParkingService();
        try{
            $list = $db_house_visitor_service->getPositionLists($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$list);
    }

    /**
     * 设置显屏配置内容
     * @author:zhubaodi
     * @date_time: 2022/4/15 13:12
     */
    public function test(){
        $db_house_visitor_service = new HouseNewParkingService();
        try{
            $list = $db_house_visitor_service->test();
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$list);
    }

    /**
     * 查询车辆缴费列表
     * @author:zhubaodi
     * @date_time: 2022/5/17 10:46
     */
    public function getOrderList(){
        $data['uid'] = $this->request->log_uid;
        $data['village_id'] = $this->request->param('village_id',0);
        if (empty($data['uid'])||empty($data['village_id'])){
            return api_output_error(1002, '请先登录');
        }
        $data['page'] = $this->request->param('page');//标签id
        $data['limit'] =10;
        $db_house_new_park_service = new HouseNewParkingService();
        try{
            $list = $db_house_new_park_service->getOrderList($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$list);

    }

    /**
     * 查询车辆缴费详情
     * @author:zhubaodi
     * @date_time: 2022/5/17 10:47
     */
    public function getOrderDetail(){
       $data['uid'] = $this->request->log_uid;
        $data['village_id'] = $this->request->param('village_id',0);
        $data['order_id'] = $this->request->param('order_id',0);
       /* $data['uid'] = 7356;
        $data['village_id']=1;
        $data['order_id'] =80371;*/
        if (empty($data['uid'])||empty($data['village_id'])){
            return api_output_error(1002, '请先登录');
        }
        if (empty($data['order_id'])){
            return api_output_error(1002, '订单id不能为空');
        }
        $db_house_new_park_service = new HouseNewParkingService();
        try{
            $list = $db_house_new_park_service->getOrderDetail($data);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$list);
    }

    //查询车主手机号和姓名
    public function getParkUserInfo(){
        $value = $this->request->param('value',0,'int');
        $type = $this->request->param('type','','trim');
        if (!$value || !$type){
            return api_output_error(1002, '缺少必要参数');
        }
        try{
            $list = (new HouseVillageUserBindService())->getUserBindInfos($value,$type);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$list);
    }


    /**
     * D3一键同步白名单
     * @author:zhubaodi
     * @date_time: 2022/6/25 14:23
     */
    public function allAddParkWhite(){
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output_error(1002, '请先登录');
        }
        $db_house_new_park_service = new HouseNewParkingService();
        try{
            $res = $db_house_new_park_service->allAddParkWhite($data['village_id']);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }
}