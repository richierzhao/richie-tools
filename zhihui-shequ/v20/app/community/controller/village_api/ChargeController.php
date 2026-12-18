<?php
/**
 * @author : liukezhu
 * @date : 2021/6/10
 */
namespace app\community\controller\village_api;

use app\community\controller\CommunityBaseController;
use app\community\model\db\HouseVillageUserVacancy;
use app\community\model\service\HouseNewChargePrepaidService;
use app\community\model\service\HouseNewChargeProjectService;
use app\community\model\service\HouseNewChargeRuleService;
use app\community\model\service\HouseNewPorpertyService;
use app\community\model\service\HouseVillageParkingService;
use app\community\model\service\HouseVillageSingleService;
use app\community\model\service\HouseVillageUserVacancyService;
use app\community\model\service\HouseVillageService;
use app\community\model\service\HousePropertyDigitService;
use app\job\CommonLogSysJob;
use think\facade\Queue;

class ChargeController extends CommunityBaseController{


    /**
     *收费项目列表
     * @author: liukezhu
     * @date : 2021/6/10
     */
    public function ChargeProjectList(){
        $page = $this->request->param('page',0,'int');
        $keyword= $this->request->param('keyword');
        $village_id = $this->adminUser['village_id'];
        $property_id =  $this->adminUser['property_id'];

        $login_role = $this->login_role;
        if (in_array($login_role,[3,4,8])) {
            $from_type = 2;//物业
            $from_id = $property_id;
        }
        else {
            $from_type = 1;//小区
            $from_id = $village_id;
        }
        if(!$from_id)
        {
            return api_output_error(1001,'必传参数缺失');
        }
        $HouseNewChargeProjectService = new HouseNewChargeProjectService();
        $param=[
            'from_type'=>$from_type,
            'from_id'=>$from_id,
            'page'=>$page,
            'keyword'=>$keyword,
            'property_id'=>$property_id
        ];
        try{
            $list = $HouseNewChargeProjectService->getList($param);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$list);
    }

    /**
     * 收费项目详情
     * @author lijie
     * @date_time 2022/02/15
     * @return \json
     */
    public function getProjectInfo()
    {
        $id = $this->request->post('id',0);
        if(!$id){
            return api_output_error(1001,'缺少必传参数');
        }
        $HouseNewChargeProjectService = new HouseNewChargeProjectService();
        $where['id'] = $id;
        try{
            $data = $HouseNewChargeProjectService->getProjectInfo($where);
        }catch (\Exception $e){
            return api_output_error(-1,$e->getMessage());
        }
        return api_output(0,$data);
    }

    /**
     * 收费项目科目
     * @author: liukezhu
     * @date : 2021/6/11
     */
    public function getChargeSubject(){
        $HouseNewChargeProjectService = new HouseNewChargeProjectService();
        try{
            $list = $HouseNewChargeProjectService->getSubject($this->adminUser['property_id']);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$list);
    }

    /**
     * 添加收费项目
     * @author: liukezhu
     * @date : 2021/6/11
     */
    public function ChargeProjectAdd(){
        $subject_id = $this->request->param('subject_id');
        $name = $this->request->param('name');
        $img = $this->request->param('img');
        $type = $this->request->param('type');
        $refund_period = $this->request->param('refund_period',0);
        $status = $this->request->param('status');
        if (empty($subject_id)){
            return api_output(1001,[],'请选择收费科目！');
        }
        if (empty($name)){
            return api_output(1001,[],'请输入收费项目名称！');
        }
        if (empty($img)){
            return api_output(1001,[],'请上传收费项目图标！');
        }
        $HouseNewChargeProjectService = new HouseNewChargeProjectService();
        $param=array(
            'village_id' => $this->adminUser['village_id'],
            'name'=>$name,
            'subject_id'=>$subject_id,
            'img'=>$img,
            'refund_period'=>$refund_period,
            'status'=>$status
        );
        if(intval($type)){
            $param['type']=$type;
        }
        try{
            $id=$HouseNewChargeProjectService->add($param);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        if($id<1){
            return api_output_error(1001,'添加失败');
        }else{
            return api_output(0,$id);
        }
    }

    public function ChargeProjectIcon(){
        $type = $this->request->param('type');
        if (empty($type)){
            return api_output(1001,[],'请选择收费科目！');
        }
        $HouseNewChargeProjectService = new HouseNewChargeProjectService();
        try{
            $list = $HouseNewChargeProjectService->getIcon($type);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$list);
    }

    /**
     * 收费项目编辑回显
     * @author: liukezhu
     * @date : 2021/6/11
     */
    public function ChargeProjectEdit(){
        $id = $this->request->param('id','','intval');
        if (empty($id)){
            return api_output(1001,[],'id不能为空！');
        }
        $HouseNewChargeProjectService = new HouseNewChargeProjectService();
        try{
            $param=array(
                'village_id' => $this->adminUser['village_id'],
                'id'=>$id
            );
            $id=$HouseNewChargeProjectService->edit($param);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        if(!$id){
            return api_output_error(1001,'数据不存在');
        }else{
            return api_output(0,$id);
        }
    }

    /**
     * 删除收费项目
     * @author: zhubaodi
     * @date : 2021/11/22
     */
    public function delChargeProject(){
        $id = $this->request->param('id','','intval');
        if (empty($id)){
            return api_output(1001,[],'id不能为空！');
        }
        $HouseNewChargeProjectService = new HouseNewChargeProjectService();
        try{
            $param=array(
                'village_id' => $this->adminUser['village_id'],
                'id'=>$id
            );
            $id=$HouseNewChargeProjectService->del($param);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        if(!$id){
            return api_output_error(1001,'删除失败');
        }else{
            return api_output(0,['res'=>''],'删除成功');
        }
    }
    /**
     *收费项目编辑提交
     * @author: liukezhu
     * @date : 2021/6/11
     */
    public function ChargeProjectSub(){
        $id = $this->request->param('id');
        $name = $this->request->param('name');
        $img = $this->request->param('img');
        $status = $this->request->param('status');
        $refund_period = $this->request->param('refund_period',0);
        if (empty($id)){
            return api_output(1001,[],'缺少必要参数！');
        }
        if (empty($name)){
            return api_output(1001,[],'请输入收费项目名称！');
        }
        if (empty($img)){
            return api_output(1001,[],'请上传收费项目图标！');
        }
        if (empty($status)){
            return api_output(1001,[],'请选择状态！');
        }
        $HouseNewChargeProjectService = new HouseNewChargeProjectService();
        $param=array(
            'id'=>$id,
            'village_id' => $this->adminUser['village_id'],
            'name'=>$name,
            'img'=>$img,
            'refund_period'=>$refund_period,
            'status'=>$status
        );
        try{
            $ids=$HouseNewChargeProjectService->edit($param,$id);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        if($ids<1){
            return api_output_error(1001,'添加失败');
        }else{
            return api_output(0,$ids);
        }
    }


    /**
     * 收费规则列表
     * @author: liukezhu
     * @date : 2021/6/11
     */
    public function ChargeRuleList(){
        $charge_project_id = $this->request->param('charge_project_id',0);
        $subjectId = $this->request->param('subjectId',0);
        $page = $this->request->param('page','1','int');
        $keyword= $this->request->param('keyword');
        $type = $this->request->param('type','');
        $village_id = $this->adminUser['village_id'];
        $property_id =  $this->adminUser['property_id'];
        $login_role = $this->login_role;
        if (in_array($login_role,[3,4,8])) {
            $from_type = 2;//物业
            $from_id = $property_id;
        }
        else {
            $from_type = 1;//小区
            $from_id = $village_id;
        }
        if(!$from_id)
        {
            return api_output_error(1001,'必传参数缺失');
        }
        $HouseNewChargeRuleService = new HouseNewChargeRuleService();
        $param=[
            'from_type'=>$from_type,
            'from_id'=>$from_id,
            'page'=>$page,
            'keyword'=>$keyword,
            'charge_project_id'=>$charge_project_id,
            'subjectId'=>$subjectId,
            'type' => $type
        ];
        try{
            $list = $HouseNewChargeRuleService->getList($param);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$list);
    }

    /**
     * 校验收费标准返格式
     * @author: liukezhu
     * @date : 2021/6/12
     */
    public function checkChargeRule(){
        $charge_project_id= $this->request->param('charge_project_id','','intval');
        if (empty($charge_project_id)){
            return api_output(1001,[],'缺少必要参数！');
        }
        $HouseNewChargeRuleService = new HouseNewChargeRuleService();
        try{
            $param=array(
                'village_id' => $this->adminUser['village_id'],
                'charge_project_id'=>$charge_project_id
            );
            $list = $HouseNewChargeRuleService->ruleParam($param);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$list);
    }

    /**
     * 收费规则账单类型数据
     * @author: liukezhu
     * @date : 2021/6/15
     */
    public function ChargeRuleBillParam(){
        $HouseNewChargeRuleService = new HouseNewChargeRuleService();
        try{
            $list = $HouseNewChargeRuleService->ruleBillParam();
            $village_id = $this->adminUser['village_id'];
            $service_house_village = new HouseVillageService();
            $village_info = $service_house_village->getHouseVillageInfo(['village_id'=>$village_id],'property_id,property_name,village_name');
            $digit_type=1;  //1四舍五入 2全舍
            if($village_info && !$village_info->isEmpty()){
                $village_info = $village_info->toArray();
                $db_house_property_digit_service = new HousePropertyDigitService();
                $digit_info =$db_house_property_digit_service->get_one_digit(['property_id'=>$village_info['property_id']]);
                if(!empty($digit_info) && $digit_info['type']>0){
                     $digit_type=$digit_info['type'];
                }
            }
            $list['digit_type_txt']='四舍五入';
            $list['digit_type']=$digit_type;
            if($digit_type==2){
                $list['digit_type_txt']='全舍';
            }
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$list);
    }

    /**
     *添加收费标准     todo 收费标准 添加和 编辑  未生效前 添加和编辑 根据 时间类型 年月日  去重 可随意添加 未生效时间段
                         注意当前 2021年6月10  号 按月只能添加 7月  按日只能添加11日   按年 只能加 2022年
     * @author: liukezhu
     * @date : 2021/6/15
     */
    public function ChargeRuleAdd(){
        $post = $this->request->param('post');
        if(empty($post)) return api_output(1001,[],'缺少必要参数！');
        $post['village_id']=$this->adminUser['village_id'];
        $HouseNewChargeRuleService = new HouseNewChargeRuleService();
        try{
            $id=$HouseNewChargeRuleService->add($post);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        if($id<1){
            return api_output_error(1001,'添加失败');
        }else{
            return api_output(0,$id);
        }
    }

    /**
     *回显收费标准
     * @author: liukezhu
     * @date : 2021/6/15
     */
    public function ChargeRuleEdit(){
        $id = $this->request->param('id','','intval');
        $type = $this->request->param('type','');
        if (empty($id)){
            return api_output(1001,[],'id不能为空！');
        }
        $HouseNewChargeRuleService = new HouseNewChargeRuleService();
        try{
            $param=array(
                'village_id' => $this->adminUser['village_id'],
                'id'=>$id,
                'type'=>$type
            );
            $id=$HouseNewChargeRuleService->edit($param);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        if(!$id){
            return api_output_error(1001,'数据不存在');
        }else{
            return api_output(0,$id);
        }
    }

    /**
     * 提交收费标准
     * @author: liukezhu
     * @date : 2021/6/15
     * @return \json
     */
    public function ChargeRuleSub(){
        $post = $this->request->param('post');
        if(empty($post)) return api_output(1001,[],'缺少必要参数！');
        $post['village_id']=$this->adminUser['village_id'];
        $HouseNewChargeRuleService = new HouseNewChargeRuleService();
        try{
            $id=$HouseNewChargeRuleService->edit($post,true);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        if($id<1){
            return api_output_error(1001,'提交失败');
        }else{
            return api_output(0,$id);
        }
    }


    /**
     * 删除收费规则
     * @author: liukezhu
     * @date : 2021/6/15
     * @return \json
     */
    public function ChargeRuleDel(){
        $id = $this->request->param('id','','intval');
        if (empty($id)){
            return api_output(1001,[],'id不能为空！');
        }
        $HouseNewChargeRuleService = new HouseNewChargeRuleService();
        try{
            $param=array(
                'village_id' => $this->adminUser['village_id'],
                'id'=>$id
            );
            $id=$HouseNewChargeRuleService->del($param);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        if(!$id){
            return api_output_error(1001,'删除失败');
        }else{
            return api_output(0,$id);
        }
    }

    /**
     *预缴周期列表
     * @author: liukezhu
     * @date : 2021/6/11
     */
    public function ChargePrepaidList(){
        $charge_rule_id = $this->request->param('charge_rule_id');
        $page = $this->request->param('page','1','int');
        $type = $this->request->param('type','');
        $village_id = $this->adminUser['village_id'];
        $property_id =  $this->adminUser['property_id'];
        $login_role = $this->login_role;
        if (in_array($login_role,[3,4,8])) {
            $from_type = 2;//物业
            $from_id = $property_id;
        }
        else {
            $from_type = 1;//小区
            $from_id = $village_id;
        }
        if(!$from_id)
        {
            return api_output_error(1001,'必传参数缺失');
        }
        $HouseNewChargePrepaidService = new HouseNewChargePrepaidService();
        $param=[
            'from_type'=>$from_type,
            'from_id'=>$from_id,
            'page'=>$page,
            'type'=>$type,
            'charge_rule_id'=>intval($charge_rule_id)
        ];
        try{
            $list = $HouseNewChargePrepaidService->getList($param);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$list);
    }

    /**
     *获取预缴周期参数
     * @author: liukezhu
     * @date : 2021/6/11
     */
    public function getPrepaidCycle(){
        $charge_rule_id = $this->request->param('charge_rule_id','0', 'intval');  //收费标准id
        $HouseNewChargePrepaidService = new HouseNewChargePrepaidService();
        try{
            $list=$HouseNewChargePrepaidService->getPrepaidCycle($charge_rule_id);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$list);
    }

    /**
     *添加预缴周期
     * @author: liukezhu
     * @date : 2021/6/11
     */
    public function ChargePrepaidAdd(){
        $cycle = $this->request->param('cycle');                                    //预缴周期
        $cycle_param = $this->request->param('cycle_param', '0', 'intval');          //自定义预缴周期值
        $type = $this->request->param('type');                                        //优惠模式
        $rate = $this->request->param('rate');                                        //折扣率
        $give_cycle_param = $this->request->param('give_cycle_param');                //赠送周期参数
        $give_cycle_txt = $this->request->param('give_cycle_txt', '0', 'intval');    //自定义赠送周期值
        $custom_txt = $this->request->param('custom_txt');                            //自定义文本
        $charge_rule_id = $this->request->param('charge_rule_id');                    //收费标准id
        $status = $this->request->param('status');
        if (empty($cycle)){
            return api_output(1001,[],'请选择预缴周期！');
        }
        if (empty($type)){
            return api_output(1001,[],'请选择优惠模式！');
        }
        $HouseNewChargePrepaidService = new HouseNewChargePrepaidService();
        $param=array(
            'charge_rule_id'=>intval($charge_rule_id),
            'village_id' => $this->adminUser['village_id'],
            'cycle'=>intval($cycle),
            'type'=>intval($type),
            'custom_txt'=>'',
            'rate'=>0,
            'give_cycle_param'=>0,
            'give_cycle_txt'=>$give_cycle_txt,
            'cycle_param'=>$cycle_param,
            'status'=>$status
        );
        if($type == 1){
            //折扣
            if(empty($rate)){
                return api_output(1001,[],'请选择折扣率');
            }
            $param['rate']=intval($rate);
        }elseif ($type == 2){
            //赠送周期
            if(empty($give_cycle_param)){
                return api_output(1001,[],'请选择赠送周期');
            }
            $param['give_cycle_param']=$give_cycle_param;
        }elseif ($type == 3){
            //自定义文本
            if(empty($custom_txt)){
                return api_output(1001,[],'请输入自定义文本');
            }
            $param['custom_txt']=$custom_txt;
        }
        try{
            $id=$HouseNewChargePrepaidService->add($param);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        if($id<1){
            return api_output_error(1001,'添加失败');
        }else{
            return api_output(0,$id);
        }
    }

    /**
     * 编辑预缴周期
     * @author: liukezhu
     * @date : 2021/6/11
     */
    public function ChargePrepaidEdit(){
        $id = $this->request->param('id','','intval');
        if (empty($id)){
            return api_output(1001,[],'id不能为空！');
        }
        $HouseNewChargePrepaidService = new HouseNewChargePrepaidService();
        try{
            $param=array(
                'village_id' => $this->adminUser['village_id'],
                'id'=>$id
            );
            $id=$HouseNewChargePrepaidService->edit($param);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        if(!$id){
            return api_output_error(1001,'数据不存在');
        }else{
            return api_output(0,$id);
        }
    }

    /**
     * 提交预缴周期
     * @author: liukezhu
     * @date : 2021/6/11
     */
    public function ChargePrepaidSub(){
        $id = $this->request->param('id');
        $cycle = $this->request->param('cycle');                                    //预缴周期
        $cycle_param = $this->request->param('cycle_param', '0', 'intval');          //自定义预缴周期值
        $type = $this->request->param('type');                                        //优惠模式
        $rate = $this->request->param('rate');                                        //折扣率
        $give_cycle_param = $this->request->param('give_cycle_param');                //赠送周期参数
        $give_cycle_txt = $this->request->param('give_cycle_txt', '0', 'intval');    //自定义赠送周期值
        $custom_txt = $this->request->param('custom_txt');                            //自定义文本
        $status = $this->request->param('status');
        if (empty($type)){
            return api_output(1001,[],'请选择优惠模式！');
        }
        if (empty($status)){
            return api_output(1001,[],'请选择状态！');
        }
        $HouseNewChargePrepaidService = new HouseNewChargePrepaidService();
        $param=array(
            'id'=>$id,
            'village_id' => $this->adminUser['village_id'],
            'cycle'=>intval($cycle),
            'type'=>intval($type),
            'rate'=>0,
            'give_cycle_param'=>0,
            'cycle_param'=>$cycle_param,
            'give_cycle_txt'=>$give_cycle_txt,
            'custom_txt'=>'',
            'status'=>$status
        );
        if($type == 1){
            //折扣
            if(empty($rate)){
                return api_output(1001,[],'请选择折扣率');
            }
            $param['rate']=intval($rate);
        }elseif ($type == 2){
            //赠送周期
            if(empty($give_cycle_param)){
                return api_output(1001,[],'请选择赠送周期');
            }
            $param['give_cycle_param']=$give_cycle_param;
        }elseif ($type == 3){
            //自定义文本
            if(empty($custom_txt)){
                return api_output(1001,[],'请输入自定义文本');
            }
            $param['custom_txt']=$custom_txt;
        }
        try{
            $id=$HouseNewChargePrepaidService->edit($param,$id);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        if($id<1){
            return api_output_error(1001,'提交失败');
        }else{
            return api_output(0,$id);
        }
    }

    /**
     * 删除预缴周期
     * @author: liukezhu
     * @date : 2021/6/11
     * @return \json
     */
    public function ChargePrepaidDel(){
        $id = $this->request->param('id','','intval');
        if (empty($id)){
            return api_output(1001,[],'id不能为空！');
        }
        $HouseNewChargePrepaidService = new HouseNewChargePrepaidService();
        try{
            $param=array(
                'village_id' => $this->adminUser['village_id'],
                'id'=>$id
            );
            $id=$HouseNewChargePrepaidService->del($param);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }
        if(!$id){
            return api_output_error(1001,'删除失败');
        }else{
            return api_output(0,$id);
        }
    }

    /**
     * 编辑收费设置
     * @author:zhubaodi
     * @date_time: 2021/6/16 14:27
     */
    public function editChargeSet()
    {
        // 获取登录信息
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output(1002, [], '请先登录到小区后台！');
        }
        $data['refund_term'] = $this->request->param('refund_term', 0, 'intval');
        $data['call_date'] = $this->request->param('call_date', 0, 'intval');
        $data['call_type'] = $this->request->param('call_type', 0, 'intval');
        $data['is_combine'] = $this->request->param('is_combine', 0, 'intval');
        $serviceChargeProject = new HouseNewChargeProjectService();
        try {
            $set_id = $serviceChargeProject->editChargeSet($data);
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
     * 查询新版收费设置
     * @author:zhubaodi
     * @date_time: 2021/6/16 14:27
     */
    public function chargeSetInfo()
    {
        // 获取登录信息
        $village_id = $this->adminUser['village_id'];
        if (empty($village_id)){
            return api_output(1002, [], '请先登录到小区后台！');
        }
        $serviceChargeProject = new HouseNewChargeProjectService();

        try {
            $chargeSetInfo = $serviceChargeProject->getChargeSetInfo($village_id);
        } catch (\Exception $e) {
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0, $chargeSetInfo);
    }


    /**
     * 查询收费标准绑定列表
     * @author:zhubaodi
     * @date_time: 2021/6/18 10:27
     */
    public function standardBindList()
    {
        // 获取登录信息
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output(1002, [], '请先登录到小区后台！');
        }

        $data['rule_id'] = $this->request->param('rule_id', 0, 'intval');
        if (empty($data['rule_id'] )){
            return api_output(1001, [], '收费标准不能为空！');
        }
        $data['bind_type'] = $this->request->param('bind_type', 0, 'intval');
        if (empty($data['bind_type'] )){
            return api_output(1001, [], '收费标准绑定类型不能为空！');
        }
        if ($data['bind_type']==1){
            $data['vecancy_id'] = $this->request->param('vacancy', '', 'trim');
        }else{
            $data['garage_id'] = $this->request->param('garage_id', 0, 'intval');
            $data['position_num'] = $this->request->param('position_num', '', 'trim');
        }

        $data['page'] = $this->request->param('page', 0, 'intval');
        $data['limit']=10;
        $serviceChargeProject = new HouseNewChargeRuleService();

       // print_r($data);exit;
        try {
            $chargeSetInfo = $serviceChargeProject->getStandardBindList($data);
        } catch (\Exception $e) {
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0, $chargeSetInfo);
    }


    /**
     * 添加收费标准绑定
     * @author:zhubaodi
     * @date_time: 2021/6/18 10:27
     */
    public function addStandardBind()
    {
        set_time_limit(0);
        // 获取登录信息
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output(1002, [], '请先登录到小区后台！');
        }
        $data['bind_type'] = $this->request->param('bind_type', 0, 'intval');
        if (empty($data['bind_type'])){
            return api_output(1000, ['status'=>1000,'msg'=>'绑定类型不能为空'], '绑定类型不能为空');
        }
        $data['rule_id'] = $this->request->param('rule_id', 0, 'intval');
        if (empty($data['rule_id'])){
            return api_output(1000, ['status'=>1000,'msg'=>'收费标准id不能为空'], '收费标准id不能为空');
        }

        $serviceChargeProject = new HouseNewChargeRuleService();
        $data['custom_value'] = $this->request->param('custom_value', '', 'trim');
        if (!empty($data['custom_value'])){
            if(!is_numeric($data['custom_value'])||$data['custom_value']<0){
                return api_output(1000, ['status'=>1000,'msg'=>'请正确输入自定义字段值'], '请正确输入自定义字段值');
            }
        }
        $data['order_add_time'] = $this->request->param('order_add_time', '', 'trim');
        $data['cycle'] = $this->request->param('cycle', '', 'trim');

        if (!empty($data['cycle'])){
            if(floor($data['cycle'])!= $data['cycle']||$data['cycle']<1){
                return api_output(1001, [], '请正确输入收费周期');
            }
        }
        if ($data['bind_type']==1){
            $data['pigcms_id'] = $this->request->param('pigcms_id', '', 'trim');
            $data['position_id'] = $this->request->param('position_id', '', 'trim');
            if(empty($data['pigcms_id'])&&empty($data['position_id'])){
                return api_output(1000, ['status'=>1000,'msg'=>'请选择需要绑定的房间或车位'], '请选择需要绑定的房间或车位');
            }
        }else{
            $data['pigcms_arr'] = $this->request->param('pigcms_arr', '', 'trim');
            if(empty($data['pigcms_arr'])){
                return api_output(1000, ['status'=>1000,'msg'=>'请选择需要绑定的房间'], '请选择需要绑定的房间!');
            }
            $data['pigcms_id'] = $serviceChargeProject->getVacancyList($data['pigcms_arr']);
            if(isset($data['pigcms_id']['code']) && $data['pigcms_id']['code'] == 1003){
                return api_output(1000, ['status'=>1000,'msg'=>$data['pigcms_id']['msg']], $data['pigcms_id']['msg']);
            }
           //  print_r($data['pigcms_id']);exit;
        }
        try {
            $chargeSetInfo = $serviceChargeProject->addAllStandardBind($data);
        } catch (\Exception $e) {
            return api_output(1000, ['status'=>1000,'msg'=>$e->getMessage()], $e->getMessage());
        }
        return api_output(0, $chargeSetInfo);
    }

    /**
     * 批量绑定车场
     * @author:zhubaodi
     * @date_time: 2022/3/7 18:07
     */
    public function addBindAllPosition(){
        // 获取登录信息
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output(1002, [], '请先登录到小区后台！');
        }
        $data['rule_id'] = $this->request->param('rule_id', 0, 'intval');
        if (empty($data['rule_id'])){
            return api_output(1001, [], '收费标准id不能为空');
        }
        $serviceChargeProject = new HouseNewChargeRuleService();
        $data['garage_id'] = $this->request->param('garage_id', '', 'trim');
        if(empty($data['garage_id'])){
            return api_output(1001, [], '请选择需要绑定的车场');
        }
        try {
            $chargeSetInfo = $serviceChargeProject->addBindAllPosition($data);
        } catch (\Exception $e) {

            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0, $chargeSetInfo);
    }

    /**
     * 查询收费标准详情
     * @author:zhubaodi
     * @date_time: 2021/6/23 19:27
     */
    public function getRuleInfo()
    {
        // 获取登录信息
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output(1002, [], '请先登录到小区后台！');
        }
        $data['rule_id'] = $this->request->param('rule_id', 0, 'intval');
        if (empty($data['rule_id'])){
            return api_output(1001, [], '收费标准id不能为空');
        }

        try {
            $serviceChargeRule = new HouseNewChargeRuleService();
            $ruleInfo= $serviceChargeRule->getRuleInfo($data['rule_id']);
            if ($ruleInfo['charge_type']==2){
                $ruleInfo['is_show'] = 1;
            }else {
                if (empty($ruleInfo['fees_type']) || ($ruleInfo['bill_type'] == 1 && empty($ruleInfo['unit_gage'])) || ($ruleInfo['charge_type'] != 2 && empty($ruleInfo['unit_gage']))) {
                    $ruleInfo['is_show'] = 2;
                } else {
                    $ruleInfo['is_show'] = 1;
                }
            }
        } catch (\Exception $e) {
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0, $ruleInfo);
    }


    /**
     * 解除收费标准绑定
     * @author:zhubaodi
     * @date_time: 2021/6/18 10:27
     */
    public function delStandardBind()
    {
        // 获取登录信息
        $village_id = $this->adminUser['village_id'];
        if (empty($village_id)){
            return api_output(1002, [], '请先登录到小区后台！');
        }
        $data['bind_id'] = $this->request->param('bind_id', 0, 'intval');
        if (empty($data['bind_id'])){
            return api_output(1001, [], '绑定id不能为空！');
        }
        $serviceChargeProject = new HouseNewChargeRuleService();

        try {
            $chargeSetInfo = $serviceChargeProject->delStandardBind($data);
        } catch (\Exception $e) {
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0, $chargeSetInfo);
    }


    /**
     * 查询添加绑定列表
     * @author:zhubaodi
     * @date_time: 2021/6/18 10:27
     */
    public function abbBindList()
    {
         // 获取登录信息
        $data['village_id'] = $this->adminUser['village_id'];
        if (empty($data['village_id'])){
            return api_output(1002, [], '请先登录到小区后台！');
        }
        $data['page'] = $this->request->param('page', 0, 'intval');
        $data['page']=empty($data['page'])?1:$data['page'];
        $data['limit']=10;
        $data['bind_type'] = $this->request->param('bind_type', 0, 'intval');
        $data['rule_id'] = $this->request->param('rule_id', 0, 'intval');
        if (empty($data['rule_id'] )){
            return api_output(1001, [], '收费标准不能为空！');
        }

        try {
            $serviceChargeRule = new HouseNewChargeRuleService();
            $ruleInfo= $serviceChargeRule->getRuleInfo($data['rule_id']);
        } catch (\Exception $e) {
            return api_output_error(-1, $e->getMessage());
        }


        if (empty($data['bind_type'] )){
            return api_output(1001, [], '收费标准绑定类型不能为空！');
        }
        // 房产
        if ($data['bind_type']==1){
            $data['vacancy_id'] = $this->request->param('vacancy', '', 'trim');
            $serviceChargeProject = new HouseVillageSingleService();
            $where=[];
            $where[]=['a.village_id','=',$data['village_id']];
            $where[]=['a.is_del','=',0];
            if (!empty($data['vacancy_id'])){
              //   $where[]=['a.pigcms_id','=',$data['vacancy_id'][3]];
                if (isset($data['vacancy_id'][3])){
                    $where[]=['a.pigcms_id','=',$data['vacancy_id'][3]];
                }elseif (isset($data['vacancy_id'][2])){
                    $where[]=['a.layer_id','=',$data['vacancy_id'][2]];
                }elseif (isset($data['vacancy_id'][1])){
                    $where[]=['a.floor_id','=',$data['vacancy_id'][1]];
                } else{
                    $where[]=['a.single_id','=',$data['vacancy_id'][0]];
                }
            }

            try {
                $abbBindList = $serviceChargeProject->getVacancyList($data['rule_id'],$where,'a.*,b.single_name,c.floor_name,d.layer_name',$data['page'],$data['limit'],true);
            } catch (\Exception $e) {
                return api_output_error(-1, $e->getMessage());
            }
        }else{
            // 车位
            $data['garage_id'] = $this->request->param('garage_id', 0, 'intval');
            $data['position_num'] = $this->request->param('position_num', '', 'trim');
            $serviceChargeProject = new HouseVillageParkingService();
            $where=[];
            $where[]=['pp.village_id','=',$data['village_id']];
            if (!empty($data['garage_id'])){
                $where[]=['pp.garage_id','=',$data['garage_id']];
            }
            if (!empty($data['position_num'])){
                $where[]=['pp.position_num','=',$data['position_num']];
            }

            try {
                $abbBindList = $serviceChargeProject->getParkingPositionList($data['rule_id'],$where,'pp.*,pg.garage_num',$data['page'],$data['limit'],'pp.position_id DESC',true);
            } catch (\Exception $e) {
                return api_output_error(-1, $e->getMessage());
            }
        }

        $abbBindList['ruleInfo']= $ruleInfo;
        return api_output(0, $abbBindList);
    }


    public function getGarageList(){
        // 获取登录信息
        $village_id = $this->adminUser['village_id'];
        if (empty($village_id)){
            return api_output(1002, [], '请先登录到小区后台！');
        }
        $service_garage=new HouseVillageParkingService();
        $garageList=$service_garage->getParkingGarageLists(['village_id'=>$village_id],'*',0,0);
        return api_output(0, $garageList);

    }

    /**
     * 删除收费项目
     * 1、如果收费项目是空的，则可以直接删除
     * 2、如果是收费项目非空需要终止，然后需要提醒先删除收费标准，再删除。
     * @return \json
     * @author cc
     */
    public function deleteProjectIdDel()
    {
        // 获取登录信息
        $village_id = $this->adminUser['village_id'];
        if (empty($village_id)){
            return api_output(1002, [], '请先登录到小区后台！');
        }

        $projectId = $this->request->param('id', 0, 'intval');
        $HouseNewChargeProjectService = new HouseNewChargeProjectService();
        $where['village_id'] = $village_id;
        $where['id'] = $projectId;
        $field = 'id,subject_id,village_id';
        try{
            $projectInfo = $HouseNewChargeProjectService->getOneChargeProject($where,$field);
        }catch (\Exception $e){
            return api_output_error(-1, $e->getMessage());
        }

        if (empty($projectInfo)){
            return api_output(1001, [], '该收费项已不存在！！');
        }

        $HouseNewChargeRuleService = new HouseNewChargeRuleService();
        $param=[
            'village_id'=>$projectInfo['village_id'],
            'charge_project_id'=>$projectInfo['id']
        ];

        $projectIdRuleCount = $HouseNewChargeRuleService->getChargeCountByProjectId($param);

        if ($projectIdRuleCount >= 1){
            return api_output(1001, [], '该收费项目现在已关联（'.$projectIdRuleCount.'）条收费标准，请到【收费标准管理】里先删除收费标准”！！');
        }

        try {
            $delWhere['id'] = $projectInfo['id'];
            $delWhere['village_id'] = $projectInfo['village_id'];
            $delStatu = $HouseNewChargeProjectService->deleteChargeProject($delWhere);
        } catch (\Exception $e) {
            return api_output_error(-1, $e->getMessage());
        }
        if ($delStatu) {
            return api_output(0, '删除成功');
        } else {
            return api_output(1003, [], '删除失败，请刷新页面再试！');
        }
    }

    /**
     * 获取收费科目下的收费项目
     * User: zhanghan
     * Date: 2022/1/11
     * Time: 14:00
     * @return \json
     */
    public function getChargeProject(){
        $village_id = $this->adminUser['village_id'];
        $subject_id =  $this->request->post('subject_id');
        if(empty($subject_id)){
            return api_output_error(1003, '请选择科目');
        }

        $HouseNewChargeProjectService = new HouseNewChargeProjectService();
        $where = [];
        $where[] = ['village_id','=',$village_id];
        $where[] = ['subject_id','=',$subject_id];
        $where[] = ['status','=',1];
        try{
            $list = $HouseNewChargeProjectService->getProjectList($where,'id,name');
        }catch (\Exception $e){
            return api_output_error(1003, $e->getMessage());
        }
        return api_output(0,$list);
    }

    public function getMonthParkRuleList(){
        // 获取登录信息
        $data['village_id'] = $this->adminUser['village_id'];
       //$data['village_id']=50;
        if (empty($data['village_id'])){
            return api_output(1002, [], '请先登录到小区后台！');
        }
        $data['page'] = $this->request->param('page', 0, 'intval');
        $data['page']=empty($data['page'])?1:$data['page'];
        $data['limit']=10;
        $data['garage_id'] = $this->request->param('garage_id', 0, 'intval');
        if (empty($data['garage_id'] )){
            return api_output(1001, [], '车库id不能为空！');
        }
        try {
            $serviceChargeRule = new HouseNewChargeRuleService();
            $ruleInfo= $serviceChargeRule->getMonthParkRuleList($data);
        } catch (\Exception $e) {
            return api_output_error(-1, $e->getMessage());
        }
        return api_output(0,$ruleInfo);
    }

}