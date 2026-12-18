<?php
/**
 * Created by PhpStorm.
 * Author: zhubaodi
 * Date Time: 2021/6/10 16:30
 */
namespace app\community\controller\property_api;

use app\community\controller\CommunityBaseController;
use app\community\model\service\HouseMeterService;
use app\community\model\service\HouseNewChargeService;
use app\community\model\service\HouseNewPorpertyService;
use app\community\model\service\PropertyMenuService;

class ChargeTimeController extends CommunityBaseController{

    /**
     * 新版收费管理时间设置
     * @param  string $take_effect_time,
     * @author:zhubaodi
     * @date_time: 2021/6/10 15:33
     */
    public function takeEffectTimeSet()
    {
        // 获取登录信息
        $property_id = isset($this->request->log_uid) ? $this->request->log_uid : 0;
        $property_id =  $this->adminUser['property_id'];
        //  $admin_id=1;
        if (empty($property_id)){
            return api_output(1002, [], '请先登录到物业后台！');
        }

        $take_effect_time = $this->request->param('take_effect_time', '', 'trim');

        $serviceHouseNewPorperty = new HouseNewPorpertyService();

        try {
            $set_id = $serviceHouseNewPorperty->takeEffectTimeSet($property_id,$take_effect_time);
        } catch (\Exception $e) {
            return api_output_error(-1, $e->getMessage());
        }
        if ($set_id) {
            return api_output(0, ['set_id' => $set_id], '编辑成功');
        } else {
            return api_output(1003, [], '编辑失败！');
        }
    }

    /**
     * 查询新版收费管理时间设置
     * @author:zhubaodi
     * @date_time: 2021/6/10 16:27
     */
    public function takeEffectTimeInfo()
    {
        // 获取登录信息
        $property_id = isset($this->request->log_uid) ? $this->request->log_uid : 0;
        $property_id =  $this->adminUser['property_id'];
        if (!$property_id) {
            return api_output(1002, [], '请先登录到物业后台！');
        }
        $serviceHouseNewPorperty = new HouseNewPorpertyService();

        try {
            $takeEffectTimeInfo = $serviceHouseNewPorperty->getTakeEffectTimeInfo($property_id);
        } catch (\Exception $e) {
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0, $takeEffectTimeInfo);
    }


    /**
     * 查询收费科目列表
     * @author:zhubaodi
     * @date_time: 2021/6/11 14:01
     */
    public function chargeNumberList() {
        // 获取登录信息
        $property_id = isset($this->request->log_uid) ? $this->request->log_uid : 0;
        $property_id =  $this->adminUser['property_id'];
        if (!$property_id) {
            return api_output(1002, [], '请先登录到物业后台！');
        }
        $page = $this->request->param('page',0,'intval');
        $limit = 20;
        $serviceHouseNewPorperty = new HouseNewPorpertyService();
        try {
            $number_list = $serviceHouseNewPorperty->getChargeNumberList($property_id,$page,$limit);
        } catch (\Exception $e) {
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$number_list);
    }


    /**
     * 查询收费科目详情
     * @author: zhubaodi
     * @param integer $id
     * @date_time: 2021/6/11 14:01
     * @return \json
     */
    public function chargeNumberInfo() {
        $property_id = isset($this->request->log_uid) ? $this->request->log_uid : 0;
        $property_id =  $this->adminUser['property_id'];
        if (!$property_id) {
            return api_output(1002, [], '请先登录到物业后台！');
        }
        $id = $this->request->param('id','','intval');
        $serviceHouseNewPorperty = new HouseNewPorpertyService();
        try {
            $number_info = $serviceHouseNewPorperty->getChargeNumberInfo($id);
        } catch (\Exception $e) {
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$number_info);

    }

    /**
     * 添加收费科目
     * @param 传参
     * array (
     *  'name'=> '收费科目名称',
     *  'charge_type'=> '收费类别',
     *  'status'=> '收费科目状态 1:正常 2:关闭',
     * )
     * @author: zhubaodi
     * @date_time: 2021/6/11 14:01
     * @return \json
     */
    public function addChargeNumber() {
        // 获取登录信息
       // $data['property_id'] = isset($this->request->log_uid) ? $this->request->log_uid : 0;
        $data['property_id'] =  $this->adminUser['property_id'];
        if (! $data['property_id']) {
            return api_output(1002, [], '请先登录到物业后台！');
        }

        $data['charge_number_name'] = $this->request->param('charge_number_name','','trim');
        if (empty( $data['charge_number_name'])) {
            return api_output(1001,[],'请上传收费科目名称！');
        }
        $data['charge_type'] = $this->request->param('charge_type','','trim');
        if (empty( $data['charge_type'])) {
            return api_output(1001,[],'请上传收费类别！');
        }
        $data['status'] = $this->request->param('status','','intval');
        if (empty($data['status'])) {
            return api_output(1001,[],'请选择收费科目状态！');
        }
        $serviceHouseNewPorperty = new HouseNewPorpertyService();
        try {
            $number_id = $serviceHouseNewPorperty->addChargeNumber($data);
        } catch (\Exception $e) {
            return api_output_error(-1, $e->getMessage());
        }
        if ($number_id){
            return api_output(0,['electric_id' => $number_id],'添加成功');
        }else{
            return api_output(1003,[],'添加失败！');
        }
    }


    /**
     * 编辑收费科目
     * @param 传参
     * array (
     * 'id'=> '收费科目id',
     *  'name'=> '收费科目名称',
     *  'charge_type'=> '收费类别',
     *  'status'=> '收费科目状态 1:正常 2:关闭',
     * )
     * @author: zhubaodi
     * @date_time: 2021/6/11 14:01
     * @return \json
     */
    public function editChargeNumber() {
       // $data['property_id'] = isset($this->request->log_uid) ? $this->request->log_uid : 0;
        $data['property_id'] =  $this->adminUser['property_id'];
        if (! $data['property_id']) {
            return api_output(1002, [], '请先登录到物业后台！');
        }
        $data['id'] = $this->request->param('id','','intval');
        if (empty( $data['id'])) {
            return api_output(1001,[],'请上传收费科目id！');
        }
        $data['charge_number_name'] = $this->request->param('charge_number_name','','trim');
        $data['charge_type'] = $this->request->param('charge_type','','trim');
        $data['status'] = $this->request->param('status','','intval');

        $serviceHouseNewPorperty = new HouseNewPorpertyService();
        try {
            $group_id = $serviceHouseNewPorperty->editChargeNumber($data);
        } catch (\Exception $e) {
            return api_output_error(-1, $e->getMessage());
        }
        if ($group_id){
            return api_output(0,['group_id' => $group_id],'编辑成功');
        }else{
            return api_output(1003,[],'编辑失败！');
        }
    }



    /**
     * 查询线下支付列表
     * @author:zhubaodi
     * @date_time: 2021/6/11 14:01
     */
    public function offlinePayList() {
        // 获取登录信息
        $property_id = isset($this->request->log_uid) ? $this->request->log_uid : 0;
        $property_id =  $this->adminUser['property_id'];
        if (!$property_id) {
            return api_output(1002, [], '请先登录到物业后台！');
        }
        $page = $this->request->param('page',0,'intval');
        $limit = 20;
        $serviceHouseNewPorperty = new HouseNewPorpertyService();
        try {
            $number_list = $serviceHouseNewPorperty->getOfflinePayList($property_id,$page,$limit);
        } catch (\Exception $e) {
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$number_list);
    }


    /**
     * 查询线下支付详情
     * @author: zhubaodi
     * @param integer $id
     * @date_time: 2021/6/11 14:01
     * @return \json
     */
    public function offlinePayInfo() {
        $property_id = isset($this->request->log_uid) ? $this->request->log_uid : 0;
        $property_id =  $this->adminUser['property_id'];
        if (!$property_id) {
            return api_output(1002, [], '请先登录到物业后台！');
        }
        $id = $this->request->param('id','','intval');
        $serviceHouseNewPorperty = new HouseNewPorpertyService();
        try {
            $number_info = $serviceHouseNewPorperty->getOfflinePayInfo($id);
        } catch (\Exception $e) {
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$number_info);

    }

    /**
     * 添加线下支付
     * @param 传参
     * array (
     *  'name'=> '收费科目名称',
     *  'charge_type'=> '收费类别',
     *  'status'=> '收费科目状态 1:正常 2:关闭',
     * )
     * @author: zhubaodi
     * @date_time: 2021/6/11 14:01
     * @return \json
     */
    public function addOfflinePay() {
        // 获取登录信息
       // $data['property_id'] = isset($this->request->log_uid) ? $this->request->log_uid : 0;
        $data['property_id'] =  $this->adminUser['property_id'];
        if (! $data['property_id']) {
            return api_output(1002, [], '请先登录到物业后台！');
        }

        $data['name'] = $this->request->param('name','','trim');
        if (empty( $data['name'])) {
            return api_output(1001,[],'请上传线下支付方式名称！');
        }
        $serviceHouseNewPorperty = new HouseNewPorpertyService();
        try {
            $pay_id = $serviceHouseNewPorperty->addOfflinePay($data);
        } catch (\Exception $e) {
            return api_output_error(-1, $e->getMessage());
        }
        if ($pay_id){
            return api_output(0,['pay_id' => $pay_id],'添加成功');
        }else{
            return api_output(1003,[],'添加失败！');
        }
    }


    /**
     * 编辑线下支付
     * @param 传参
     * array (
     * 'id'=> '收费科目id',
     *  'name'=> '线下支付方式名称',
     * )
     * @author: zhubaodi
     * @date_time: 2021/6/11 14:01
     * @return \json
     */
    public function editOfflinePay() {
      //  $data['property_id'] = isset($this->request->log_uid) ? $this->request->log_uid : 0;
        $data['property_id'] =  $this->adminUser['property_id'];
        if (! $data['property_id']) {
            return api_output(1002, [], '请先登录到物业后台！');
        }
        $data['id'] = $this->request->param('id','','intval');
        if (empty( $data['id'])) {
            return api_output(1001,[],'请上传收费科目id！');
        }
        $data['name'] = $this->request->param('name','','trim');
        $serviceHouseNewPorperty = new HouseNewPorpertyService();
        try {
            $pay_id = $serviceHouseNewPorperty->editOfflinePay($data);
        } catch (\Exception $e) {
            return api_output_error(-1, $e->getMessage());
        }
        if ($pay_id){
            return api_output(0,['group_id' => $pay_id],'编辑成功');
        }else{
            return api_output(1003,[],'编辑失败！');
        }
    }


    /**
     * 删除线下支付方式
     * @author: zhubaodi
     * @param integer $id
     * @date_time: 2021/6/11 14:01
     * @return \json
     */
    public function delOfflinePay() {
        $property_id = isset($this->request->log_uid) ? $this->request->log_uid : 0;
        $property_id =  $this->adminUser['property_id'];
        if (!$property_id) {
            return api_output(1002, [], '请先登录到物业后台！');
        }
        $id = $this->request->param('id','','intval');
        $serviceHouseNewPorperty = new HouseNewPorpertyService();
        try {
            $number_info = $serviceHouseNewPorperty->delOfflinePay($id);
        } catch (\Exception $e) {
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$number_info);

    }
    /**
     * 删除线下支付方式
     * @author: zhubaodi
     * @param integer $id
     * @date_time: 2021/6/11 14:01
     * @return \json
     */
    public function getChargeType() {
        $property_id = isset($this->request->log_uid) ? $this->request->log_uid : 0;
        $property_id =  $this->adminUser['property_id'];
        if (!$property_id) {
            return api_output(1002, [], '请先登录到物业后台！');
        }
        $serviceHouseNewPorperty = new HouseNewChargeService();
        return api_output(0,$serviceHouseNewPorperty->charge_type_arr);

    }

    /**
     * 小区费用统计
     * @author:zhubaodi
     * @date_time: 2021/7/6 9:58
     */
    public function countVillageFee(){
        $property_id = isset($this->request->log_uid) ? $this->request->log_uid : 0;
        $property_id =  $this->adminUser['property_id'];
        if (!$property_id) {
            return api_output(1002, [], '请先登录到物业后台！');
        }
        $serviceHouseNewPorperty = new HouseNewPorpertyService();
        try {
            $count_list = $serviceHouseNewPorperty->countVillageFee($property_id);
        } catch (\Exception $e) {
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$count_list);

    }

    public function village_login(){
        $village_id = $this->request->param('village_id','','intval');
        $property_id = isset($this->request->log_uid) ? $this->request->log_uid : 0;
        $property_id =  $this->adminUser['property_id'];
        if (!$property_id) {
            return api_output(1002, [], '请先登录到物业后台！');
        }
        $serviceHouseNewPorperty = new HouseNewPorpertyService();
        try {
            $res = $serviceHouseNewPorperty->village_login($village_id,$property_id);
        } catch (\Exception $e) {
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$res);
    }
}