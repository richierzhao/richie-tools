<?php
/**
 * @author : liukezhu
 * @date : 2021/6/11
 */

namespace app\community\model\service;

use app\community\model\db\HouseNewChargeNumber;
use app\community\model\db\HouseNewChargePrepaid;
use app\community\model\db\HouseNewChargeProject;
use app\community\model\db\HouseNewChargeRule;
use app\community\model\db\HouseNewChargeStandardBind;
use app\community\model\db\HouseNewOrderLog;
use app\community\model\db\HouseNewPayOrder;
use app\community\model\db\HouseVillageInfo;
use app\community\model\db\HouseVillageLayer;
use app\community\model\db\HouseVillageParkCharge;
use app\community\model\db\HouseVillageParkConfig;
use app\community\model\db\HouseVillageParkingPosition;
use app\community\model\db\HouseVillageUserVacancy;
use app\job\AddPayOrderHouseJob;
use app\traits\AddPayOrderHouseTraits;
use think\facade\Queue;

class HouseNewChargeRuleService
{
    use AddPayOrderHouseTraits;

    protected $HouseNewChargeRule;
    protected $HouseNewChargeProject;
    protected $HouseNewChargePrepaid;
    protected $HouseNewChargeStandardBind;
    protected $HouseNewChargePrepaidService;

    public $charge_time=[
        0=>['title'=>'15分钟','value'=>15],
        1=>['title'=>'30分钟','value'=>30],
        2=>['title'=>'45分钟','value'=>45],
        3=>['title'=>'1小时','value'=>60],
    ];
    public function __construct()
    {
        $this->HouseNewChargeRule = new HouseNewChargeRule();
        $this->HouseNewChargeProject = new HouseNewChargeProject();
        $this->HouseNewChargePrepaid = new HouseNewChargePrepaid();
        $this->HouseNewChargeStandardBind = new HouseNewChargeStandardBind();
        $this->HouseNewChargePrepaidService = new HouseNewChargePrepaidService();
    }


    /**
     *收费规则列表
     * @param $param
     * @return mixed
     * @author: liukezhu
     * @date : 2021/6/11
     */
    public function getList($param)
    {
        $limit = 8;
        $page = isset($param['page']) && $param['page'] ? $param['page'] : 0;
        $where[] = ['village_id', '=', $param['from_id']];

        if(isset($param['charge_project_id']) && !empty($param['charge_project_id'])){
            $where[] = ['charge_project_id', '=', $param['charge_project_id']];
        }
        if(isset($param['subjectId']) && !empty($param['subjectId'])){
            $where[] = ['subject_id', '=', $param['subjectId']];
        }
        if (isset($param['keyword']) && !empty($param['keyword'])) {
            $where[] = ['charge_name', 'like', '%' . $param['keyword'] . '%'];
        }
        $order = 'id DESC';
        if(isset($param['type']) && $param['type'] == 'del'){
            $order = 'update_time DESC';
            $where[] = ['status', '=', 4];
        }else{
            $where[] = ['status', 'in', '1,2'];
        }
        $field = 'id,charge_name,charge_valid_type,charge_valid_time,unit_price,rate,not_house_rate,fees_type,bill_create_set,bill_arrears_set,bill_type,is_prepaid,update_time';
        $list = $this->HouseNewChargeRule->getList($where, $field, $order, $page, $limit);
        if (!empty($list)) {
            foreach ($list as &$v) {
                $v['charge_valid_time'] = date('Y-m-d', $v['charge_valid_time']);
                if (isset($v['update_time'])&&$v['update_time']) {
                    $v['update_time_txt'] = date('Y-m-d H:i:s',$v['update_time']);
                }
                /*switch ($v['charge_valid_type']) {
                    case 1:
                        //年月日
                        $v['charge_valid_time'] = date('Y-m-d', $v['charge_valid_time']);
                        break;
                    case 2:
                        //年月
                        $v['charge_valid_time'] = date('Y-m', $v['charge_valid_time']);
                        break;
                    case 3:
                        //年
                        $v['charge_valid_time'] = date('Y', $v['charge_valid_time']);
                        break;
                }*/
                $where_rule = [];
                $where_rule[] = ['r.id','=',$v['id']];
                $arr = ['water','electric','gas'];
                $charge_type = 'property';
                // 获取上级信息
                $subject = $this->HouseNewChargeRule->getFind($where_rule,'c.charge_number_name,c.charge_type,p.name');
                if($subject && !$subject->isEmpty()){
                    $subject = $subject->toArray();
                    $v['charge_number_name'] = $subject['charge_number_name'];
                    $v['project_name'] = $subject['name'];
                    $v['charge_type'] =$subject['charge_type'];
                    $charge_type = $subject['charge_type'];
                }
                $v['fees_type_status'] = $v['fees_type'];
                if(in_array($charge_type,$arr)){
                    $v['rate'] = empty($v['rate']) ? '--' : $v['rate'].'倍';
                    $v['unit_price'] = empty($v['unit_price']) ? '--' : $v['unit_price'].'元';

                    $v['not_house_rate'] = empty($v['not_house_rate']) ? '--' : $v['not_house_rate'].'%';
                    $v['fees_type'] = '--';
                    $v['bill_create_set'] = '--';
                    $v['bill_arrears_set'] = '--';
                    $v['bill_type'] = '--';
                    $v['is_prepaid'] = empty($v['is_prepaid']) ? '--' : ($v['is_prepaid'] == 1 ? '支持' : '不支持');
                }elseif($charge_type=='park_new'){
                    $v['rate'] = '--';
                    $v['not_house_rate'] = empty($v['not_house_rate']) ? '--' : $v['not_house_rate'].'%';
                    $v['unit_price'] = '--';

                    $v['fees_type'] =  '单价计量单位';
                    $v['bill_create_set'] = '--';
                    $v['bill_arrears_set'] = '--';
                    $v['bill_type'] = '手动生成';
                    $v['is_prepaid'] = empty($v['is_prepaid']) ? '--' : ($v['is_prepaid'] == 1 ? '支持' : '不支持');

                }
                else{
                    $v['rate'] = '--';
                    $v['not_house_rate'] = empty($v['not_house_rate']) ? '--' : $v['not_house_rate'].'%';
                    $v['unit_price'] = '--';

                    $v['fees_type'] = empty($v['fees_type']) ? '--' : ($v['fees_type'] == 1 ? '固定费用' : '单价计量单位');
                    $v['bill_create_set'] = empty($v['bill_create_set']) ? '--' : ($v['bill_create_set'] == 1 ? '按日生成' : ($v['bill_create_set'] == 2 ? '按月生成' : '按年生成'));
                    $v['bill_arrears_set'] = empty($v['bill_arrears_set']) ? '--' : ($v['bill_arrears_set'] == 1 ? '预生成' : '后生成');
                    $v['bill_type'] = empty($v['bill_type']) ? '--' : ($v['bill_type'] == 1 ? '手动生成' : '自动生成');
                    $v['is_prepaid'] = empty($v['is_prepaid']) ? '--' : ($v['is_prepaid'] == 1 ? '支持' : '不支持');
                }
            }
            unset($v);
        }

        $count = $this->HouseNewChargeRule->getCount($where);
        $data['list'] = $list;
        $data['total_limit'] = $limit;
        $data['count'] = $count;
        return $data;
    }

    public function getLists($param, $field = true)
    {
        $where[] = ['status', 'in', '1,2'];
        $where[] = ['charge_project_id', '=', $param['charge_project_id']];
        $list = $this->HouseNewChargeRule->getList($param, $field, 0, 0);
        if($list){
            foreach ($list as &$v){
                if($v['fees_type'] == 2 && empty($v['unit_gage'])){
                    $v['fees_type'] = 1;
                }
                $v['charge_valid_time_txt'] = date("Y-m-d H:i:s",$v['charge_valid_time']);
            }
        }
        return $list;
    }

    /**
     * 获取收费标准列表
     * @author lijie
     * @date_time 2022/01/12
     * @param $param
     * @param bool $field
     * @return mixed
     */
    public function getRuleLists($param, $field = true)
    {
        $where[] = ['status', 'in', '1,2'];
        $where[] = ['charge_project_id', '=', $param['charge_project_id']];
        $list = $this->HouseNewChargeRule->getList($param, $field, 0, 0);
        if($list){
            foreach ($list as &$v){
                if($v['fees_type'] == 2 && empty($v['unit_gage'])){
                    $v['fees_type'] = 1;
                }
                $v['charge_valid_time_txt'] = date("Y-m-d H:i:s",$v['charge_valid_time']);
                $v['bill_create_set'] = 1;
            }
        }
        return $list;
    }

    /**
     *返标准参数
     * @author: liukezhu
     * @date : 2021/6/12
     */
    public function ruleParam($param)
    {
        $where[] = ['p.village_id', '=', $param['village_id']];
        $where[] = ['p.id', '=', $param['charge_project_id']];
        if(isset($param['type']) && $param['type'] == 'del'){
            $where[] = ['p.status', 'in', '1,2,4'];
        }else{
            $where[] = ['p.status', 'in', '1,2'];
        }
        $list = $this->HouseNewChargeProject->getFind($where, 'p.id,p.name,p.type,p.subject_id,c.charge_type');
        if (!$list) {
            throw new \think\Exception("该收费项目不存在");
        }
        if (in_array($list['charge_type'], ['water', 'electric', 'gas','park_new','deposit_new'])) {
            //水电燃
            $data = [
                'is_unit_price' => true,
                'is_rate' => true,
                'is_fees_type' => false,
                'is_charge_price' => false,
                'is_cyclicity_type_set' => false,
                'is_bill_create_set' => false,
                'is_bill_arrears_set' => false,
                'is_bill_type' => false,
                'is_cycle' => false,
                'is_prepaid_disabled' => true,
                'is_prepaid_button' => false
            ];
        } else {
            $data = [
                'is_unit_price' => false,
                'is_rate' => false,
                'is_fees_type' => true,
                'is_charge_price' => true,
                'is_cyclicity_type_set' => true,
                'is_bill_create_set' => true,
                'is_bill_arrears_set' => true,
                'is_bill_type' => true,
                'is_cycle' => true,
                'is_prepaid_disabled' => false,
                'is_prepaid_button' => false
            ];
        }
        if ($list['charge_type']=='deposit_new'){
            $data['is_unit_price'] = false;
            $data['is_charge_price'] = true;
            $data['is_fees_type'] = true;
        }
        if (in_array($list['type'],[1,3]) ) {
            $data['is_prepaid_button'] = false;
            $data['is_prepaid_disabled'] = true;
        }
        if($list['type'] != 2){
            $data['is_cyclicity_type_set'] = false;
            $data['is_bill_create_set'] = false;
            $data['is_bill_arrears_set'] = false;
            $data['is_bill_type'] = false;
        }
        $db_house_new_charge_number = new HouseNewChargeNumber();
        $numberInfo =$db_house_new_charge_number->get_one(['id'=>$list['subject_id']]);
        $data['projectName'] = isset($list['name'])&&$list['name']?$list['name']:'';
        $data['charge_number_name'] = isset($numberInfo['charge_number_name'])&&$numberInfo['charge_number_name']?$numberInfo['charge_number_name']:'';
        $data['titleName'] = '';
        $data['charge_time']=$this->charge_time;
        if ($data['charge_number_name']) {
            $data['titleName'] .= '科目【'.$data['charge_number_name'].'】';
        }
        if ($data['projectName']) {
            $data['titleName'] .= '项目【'.$data['projectName'].'】';
        }
        return $data;
    }

    /**
     *返账单类型数据
     * @return array
     * @author: liukezhu
     * @date : 2021/6/15
     */
    public function ruleBillParam()
    {
        $data = array(
            'cycle_array' => array(
                array(
                    'key' => 1,
                    'value' => '按日生成'
                ),
                array(
                    'key' => 2,
                    'value' => '按月生成'
                ),
                array(
                    'key' => 3,
                    'value' => '按年生成'
                )
            ),
            'arrears_array' => array(
                array(
                    'key' => 1,
                    'value' => '预生成'
                ),
                array(
                    'key' => 2,
                    'value' => '后生成'
                ),
            )
        );
        return $data;
    }

    /**
     *添加收费规则
     * @param $param
     * @return int|string
     * @throws \think\Exception
     * @author: liukezhu
     * @date : 2021/6/15
     */
    public function add($param)
    {
        if (!isset($param['charge_project_id']) || empty($param['charge_project_id'])) {
            throw new \think\Exception("非法数据");
        }
        $where[] = ['p.id', '=', $param['charge_project_id']];
        $where[] = ['p.village_id', '=', $param['village_id']];
        $where[] = ['p.status', '<>', 4];
        $dbHouseNewChargeProject = $this->HouseNewChargeProject->getFind($where, 'p.id,p.subject_id,p.type,c.charge_type');
        if (empty($dbHouseNewChargeProject)) {
            throw new \think\Exception("该收费项目不存在");
        }
        if (isset($param['charge_name'])){
            $param['charge_name']=trim($param['charge_name']);
        }

        if (!isset($param['charge_name']) || empty($param['charge_name'])) {
            throw new \think\Exception("请输入收费标准名称");
        }
        $time = time();
        $data = array(
            'village_id' => $param['village_id'],
            'subject_id' => $dbHouseNewChargeProject['subject_id'],
            'charge_project_id' => $param['charge_project_id'],
            'charge_name' => $param['charge_name'],
            'unit_gage'=>'',
            'status' => 1,
            'add_time' => $time
        );
        if (in_array($dbHouseNewChargeProject['charge_type'], ['water', 'electric', 'gas'])) {
            //水电燃
            if (!isset($param['unit_price']) || empty($param['unit_price'])) {
                throw new \think\Exception("请输入单价");
            }
            $data['unit_price'] = abs($param['unit_price']);
            $data['charge_price'] = abs($param['unit_price']);
            $data['rate'] = (intval($param['rate']) == 0) ? 1 : intval($param['rate']);
            $data['is_prepaid'] = 2;
            if(isset($param['measure_unit']) && $param['measure_unit']){
                $data['measure_unit'] = $param['measure_unit'];
            }
            if(isset($param['measure_unit']) && empty($param['measure_unit'])){
                $data['measure_unit'] = '元/度';
            }
            $dateType = 2;
        }
        elseif ($dbHouseNewChargeProject['charge_type'] == 'park_new'){
            $param['unit_price']=isset($param['unit_price'])?$param['unit_price']:0;
            $param['rate']=isset($param['rate'])?$param['unit_price']:1;
            $park_info=$this->addNewParkRule($param);
            $data=array_merge($data,$park_info);
            $dateType = $param['bill_create_set'];
            $data['bill_create_set'] = $param['bill_create_set'];
        }
        else {
            //其它
            if (!isset($param['fees_type']) || empty($param['fees_type'])) {
                throw new \think\Exception("请选择计费模式");
            }
            if ($param['fees_type'] == 2) {
                if (!isset($param['unit_gage_type']) || empty($param['unit_gage_type'])) {
                    throw new \think\Exception("请选择计量单位");
                }
                if ($param['unit_gage_type'] == 2) {
                    if (!isset($param['unit_gage_txt']) || empty($param['unit_gage_txt'])) {
                        throw new \think\Exception("请输入自定义计量单位");
                    }
                    $data['unit_gage'] = $param['unit_gage_txt'];
                }
            }
            if (!isset($param['charge_price']) || empty($param['charge_price'])) {
                throw new \think\Exception("请输入计费金额");
            }
            $data['cyclicity_set'] = 0;
            //todo 针对收费项目类型选择周期性费用
            if($dbHouseNewChargeProject['type'] == 2){
                if (!isset($param['is_cyclicity_type_set'])) {
                    throw new \think\Exception("请选择周期性费用");
                }
                if (!isset($param['bill_arrears_set']) || empty($param['bill_arrears_set'])) {
                    throw new \think\Exception("请选择账单欠费模式");
                }
                if (!isset($param['bill_type']) || empty($param['bill_type'])) {
                    throw new \think\Exception("请选择生成账单模式");
                }
                if (intval($param['is_cyclicity_type_set']) > 0) {
                    if (!isset($param['cyclicity_set']) || empty($param['cyclicity_set'])) {
                        throw new \think\Exception("请输入周期数");
                    }
                    $data['cyclicity_set'] = $param['cyclicity_set'];
                }
                $data['bill_arrears_set'] = $param['bill_arrears_set'];
                $data['bill_type'] = $param['bill_type'];
            }
            if (!isset($param['bill_create_set']) || empty($param['bill_create_set'])) {
                throw new \think\Exception("请选择账单生成周期");
            }

            if (!isset($param['is_prepaid']) || empty($param['is_prepaid'])) {
                throw new \think\Exception("请选择是否支持预缴");
            }
            $data['fees_type'] = $param['fees_type'];
            $data['charge_price'] = abs($param['charge_price']);
            $data['unit_price'] = abs($param['charge_price']);
            $data['bill_create_set'] = $param['bill_create_set'];
            $data['is_prepaid'] = $param['is_prepaid'];
            $dateType = $param['bill_create_set'];
        }
        if (!isset($param['charge_valid_time']) || empty($param['charge_valid_time'])) {
            throw new \think\Exception("请选择费用标准生效时间");
        }
        $data['charge_valid_type'] = $dateType;
        $charge_valid_time = self::checkDate($dateType, $param['charge_valid_time'], $time);
        $data['charge_valid_time'] = $charge_valid_time;
        self::checkValidTime($data['charge_project_id'], $dateType, $charge_valid_time);
        if (isset($param['not_house_rate']) && !empty($param['not_house_rate'])) {
            $data['not_house_rate'] = $param['not_house_rate'];
        }
        if (isset($param['late_fee_reckon_day']) && !empty($param['late_fee_reckon_day'])) {
            $data['late_fee_reckon_day'] = $param['late_fee_reckon_day'];
        }
        if (isset($param['late_fee_top_day']) && !empty($param['late_fee_top_day'])) {
            $data['late_fee_top_day'] = $param['late_fee_top_day'];
        }
        if (isset($param['late_fee_rate']) && !empty($param['late_fee_rate'])) {
            if (gettype($param['late_fee_rate']) == 'double') {
                $param['late_fee_rate'] = sprintf("%.2f", $param['late_fee_rate']);
            }
            $data['late_fee_rate'] = $param['late_fee_rate'];
        }
        $data['rule_digit']=-1;
        if(isset($param['rule_digit']) && ($param['rule_digit']!='' && is_numeric($param['rule_digit']))){
            $data['rule_digit']=$param['rule_digit'];
        }
        $id=$this->HouseNewChargeRule->addFind($data);
        $this->bindChargePrepaid($id);
        return $id;
    }


   public function NextNumberArray($itm, $arr){
        $item=0;
        if(isset($arr[9]) && $itm >= $arr[9]){
            $item=$arr[9];
        }else{
            for ($i=0;$i < count($arr);$i++){
                if($itm < $arr[$i]){
                    $item=$arr[$i-1];
                    break;
                }

            }
        }
       return $item;
    }

    //todo 操作未绑定的预缴周期绑定收费标准
    private function bindChargePrepaid($rule_id){
        $where[] = ['id', '=',$rule_id];
        $where[] = ['status', '<>', 4];
        $list = $this->HouseNewChargeRule->getOne($where);
        if(!$list){
            return false;
        }
        if($list['is_prepaid'] == 2){
            //收费标准在非预缴状态下 处理未绑定预缴周期
            $data=array(
                'status'=>4,
                'update_time'=>time(),
            );
             $this->HouseNewChargePrepaid->editFind(['charge_rule_id'=>0],$data);
        }else{
            $where=[];
            $where[] = ['charge_rule_id', '=','0'];
            $where[] = ['village_id', '=',$list['village_id']];
            $where[] = ['status', '<>', 4];
            $dbHouseNewChargePrepaid= $this->HouseNewChargePrepaid->getList($where);
            $cycle_value=array_column($this->HouseNewChargePrepaidService->cycle,'value');
            unset($cycle_value[10]);
            $give_cycle=array_column($this->HouseNewChargePrepaidService->give_cycle,'value');
            unset($give_cycle[10]);
            if($dbHouseNewChargePrepaid){
                $dbHouseNewChargePrepaid=$dbHouseNewChargePrepaid->toarray();
                foreach ($dbHouseNewChargePrepaid as $v){
                    $data=[];
                    $data['charge_rule_id']=$rule_id;
                    if(intval($list['cyclicity_set']) > 0){
                        //预缴周期判断
                        if($v['cycle'] > intval($list['cyclicity_set'])){
                            if($v['cycle_param'] > 0){
                                //走的自定义预缴周期
                                $data['cycle']=$list['cyclicity_set'];
                            }else{
                                //走的选择预缴周期
                                $data['cycle']=$this->NextNumberArray($list['cyclicity_set'],$cycle_value);
                            }
                        }
                        //赠送周期判断
                        if($v['type'] == 2){
                            if(isset($data['cycle'])){
                                if($v['give_cycle_type'] > $data['cycle']){
                                    $data['give_cycle_type']=$this->NextNumberArray($data['cycle'],$give_cycle);
                                    $data['give_cycle_param']=$this->HouseNewChargePrepaidService->getGiveCycle($data['give_cycle_type'],2);
                                }
                            }
                        }
                    }
                    $this->HouseNewChargePrepaid->editFind(['id'=>$v['id']],$data);
                }
            }

        }

    }

    //todo 校验日期参数
    private function checkDate($dateType, $valid_time, $time)
    {
        $timestamp = strtotime($valid_time);
        if ($timestamp < 1) {
            throw new \think\Exception("请选择费用标准生效时间");
        }
        $date = date('Y-m-d', $timestamp);
        $division = explode('-', $date);
        switch ($dateType) {
            case 1:
                //年月日
//                if(($division[0].$division[1].$division[2]) <= date('Ymd',$time)){
//                    throw new \think\Exception("费用标准生效年月日不可小于当前时间");
//                }
                $charge_valid_time = strtotime($date);
                break;
            case 2:
                //年月
//                if(($division[0].$division[1]) < date('Ym',$time)){
//                    throw new \think\Exception("费用标准生效年月不可小于当前时间");
//                }
                $charge_valid_time = strtotime($division[0] . '-' . $division[1] . '-01');
                break;
            case 3:
                //年
//                if($division[0] < date('Y',$time)){
//                    throw new \think\Exception("费用标准生效年份不可小于当前年份");
//                }
                $charge_valid_time = strtotime($division[0] . '-01-01');
                break;
            default:
                throw new \think\Exception("请求参数格式错误");
        }
        $charge_valid_time = strtotime($date);
        return $charge_valid_time;
    }

    /**
     * 校验收费规则
     * @param $charge_project_id  收费项目id
     * @param $dateType 1:年月日 2：年月 3：年
     * @param $charge_valid_time  有效时间
     * @param int $charge_rule_id 编辑规则id
     * @throws \think\Exception
     * @author: liukezhu
     * @date : 2021/6/17
     */
    private function checkValidTime($charge_project_id, $dateType, $charge_valid_time, $charge_rule_id = 0)
    {
        $where[] = ['charge_project_id', '=', $charge_project_id];
        $where[] = ['charge_valid_type', '=', $dateType];
        $where[] = ['charge_valid_time', '=', $charge_valid_time];
        $where[] = ['status', '<>', 4];
        if ($charge_rule_id > 0) {
            $where[] = ['id', '<>', $charge_rule_id];
        }
        $list = $this->HouseNewChargeRule->getOne($where);
        if ($list) {
            throw new \think\Exception("该【" . (date('Y-m-d', $list['charge_valid_time'])) . "】有效时间已存在");
        }
    }

    /**
     *编辑收费标准
     * @param $param
     * @param bool $id
     * @return \app\community\model\db\WorkMsgAuditInfo|bool
     * @throws \think\Exception
     * @author: liukezhu
     * @date : 2021/6/15
     */
    public function edit($param, $id = false)
    {
        $where[] = ['r.id', '=', $param['id']];
        $where[] = ['r.village_id', '=', $param['village_id']];
        if(isset($param['type']) && $param['type'] == 'del'){
            $where[] = ['r.status', 'in', '1,2,4'];
        }else{
            $where[] = ['r.status', 'in', '1,2'];
        }
        $list = $this->HouseNewChargeRule->getFind($where, 'r.*,p.type,c.charge_type');
        if (empty($list)) {
            throw new \think\Exception("该收费规则不存在");
        }
        $time = time();
        if ($id) {
            if (!isset($param['charge_name']) || empty($param['charge_name'])) {
                throw new \think\Exception("请输入收费标准名称");
            }
            $data = array(
                'charge_name' => $param['charge_name'],
                'update_time' => $time,
                'unit_gage'=>''
            );
            if (in_array($list['charge_type'], ['water', 'electric', 'gas'])) {
                //水电燃
                if (!isset($param['unit_price']) || empty($param['unit_price'])) {
                    throw new \think\Exception("请输入单价");
                }
                $data['unit_price'] = abs($param['unit_price']);
                $data['measure_unit'] = $param['measure_unit'];
                $data['charge_price'] = abs($param['unit_price']);
                $data['rate'] = (intval($param['rate']) == 0) ? 1 : intval($param['rate']);
                if (isset($param['is_prepaid']) && !empty($param['is_prepaid'])) {
                    $data['is_prepaid'] = $param['is_prepaid'];
                }
                $dateType = 2;

            }
            elseif ($list['charge_type'] == 'park_new'){
                $park_info=$this->addNewParkRule($param,$list);
                $data=array_merge($data,$park_info);
                $dateType = $param['bill_create_set'];
            }
            else {
                //其它
                if (!isset($param['fees_type']) || empty($param['fees_type'])) {
                    throw new \think\Exception("请选择计费模式");
                }
                if ($param['fees_type'] == 2) {
                    if (!isset($param['unit_gage_type']) || empty($param['unit_gage_type'])) {
                        throw new \think\Exception("请选择计量单位");
                    }
                    if ($param['unit_gage_type'] == 2) {
                        if (!isset($param['unit_gage_txt']) || empty($param['unit_gage_txt'])) {
                            throw new \think\Exception("请输入自定义计量单位");
                        }
                        $data['unit_gage'] = trim($param['unit_gage_txt']);
                    }
                }

                if (!isset($param['charge_price']) || empty($param['charge_price'])) {
                    throw new \think\Exception("请输入计费金额");
                }
                $data['cyclicity_set'] = 0;
                //todo 针对收费项目类型选择周期性费用
                if($list['type'] == 2){
                    if (!isset($param['is_cyclicity_type_set'])) {
                        throw new \think\Exception("请选择周期性费用");
                    }
                    if (!isset($param['bill_arrears_set']) || empty($param['bill_arrears_set'])) {
                        throw new \think\Exception("请选择账单欠费模式");
                    }
                    if (!isset($param['bill_type']) || empty($param['bill_type'])) {
                        throw new \think\Exception("请选择生成账单模式");
                    }
                    if (intval($param['is_cyclicity_type_set']) > 0) {
                        if (!isset($param['cyclicity_set']) || empty($param['cyclicity_set'])) {
                            throw new \think\Exception("请输入周期数");
                        }
                        $data['cyclicity_set'] = $param['cyclicity_set'];
                        $prepaid_where[] = ['charge_rule_id', '=', $list['id']];
                        $prepaid_where[] = ['village_id', '=', $list['village_id']];
                        $prepaid_where[] = ['status', '<>', 4];
                        $max_cycle=$this->HouseNewChargePrepaid->getMax($prepaid_where,'cycle');
                        if($max_cycle){
                            if($data['cyclicity_set'] < $max_cycle){
                                throw new \think\Exception("该收费标准存在预缴周期，自定义周期不可低于：".$max_cycle.'周期');
                            }
                        }
                    }
                    $data['bill_arrears_set'] = $param['bill_arrears_set'];
                    $data['bill_type'] = $param['bill_type'];
                }
                if (!isset($param['bill_create_set']) || empty($param['bill_create_set'])) {
                    throw new \think\Exception("请选择账单生成周期");
                }

                if (!isset($param['is_prepaid']) || empty($param['is_prepaid'])) {
                    throw new \think\Exception("请选择是否支持预缴");
                }
                $data['fees_type'] = $param['fees_type'];
                $data['charge_price'] = abs($param['charge_price']);
                $data['unit_price'] = abs($param['charge_price']);
                $data['is_prepaid'] = $param['is_prepaid'];
                $dateType = $param['bill_create_set'];
                $data['bill_create_set'] = $param['bill_create_set'];
            }
            if (!isset($param['charge_valid_time']) || empty($param['charge_valid_time'])) {
                throw new \think\Exception("请选择费用标准生效时间");
            }
            $data['charge_valid_type'] = $dateType;
            $charge_valid_time = self::checkDate($dateType, $param['charge_valid_time'], $time);
            self::checkValidTime($list['charge_project_id'], $dateType, $charge_valid_time, $list['id']);
            $data['charge_valid_time'] = $charge_valid_time;
            if (isset($param['not_house_rate'])) {
                $data['not_house_rate'] = $param['not_house_rate'];
            }
            if (isset($param['late_fee_reckon_day']) && !empty($param['late_fee_reckon_day'])) {
                $data['late_fee_reckon_day'] = $param['late_fee_reckon_day'];
            } else {
                $data['late_fee_reckon_day'] = 0;
            }
            if (isset($param['late_fee_top_day']) && !empty($param['late_fee_top_day'])) {
                $data['late_fee_top_day'] = $param['late_fee_top_day'];
            } else {
                $data['late_fee_top_day'] = 0;
            }
            if (isset($param['late_fee_rate']) && !empty($param['late_fee_rate'])) {
                if (gettype($param['late_fee_rate']) == 'double') {
                    $param['late_fee_rate'] = sprintf("%.2f", $param['late_fee_rate']);
                }
                $data['late_fee_rate'] = $param['late_fee_rate'];
            } else {
                $data['late_fee_rate'] = 0;
            }
            $data['rule_digit']=-1;
            if(isset($param['rule_digit']) && ($param['rule_digit']!='' && is_numeric($param['rule_digit']))){
                $data['rule_digit']=$param['rule_digit'];
            }
            //todo 同步更新字段
            $this->HouseNewChargeStandardBind->editFind(['rule_id' => $list['id'], 'village_id' => $list['village_id']], ['update_time' => time(), 'charge_valid_time' => $charge_valid_time]);
            return $this->HouseNewChargeRule->editFind(['id' => $list['id']], $data);
        }
        else {
            $edit_status = [
                'cyclicity_set_txt_status' => false,
                'unit_gage_txt_status' => false,
                'is_disabled' => false
            ];
            $edit_data = array(
                'id' => $list['id'],
                'charge_name' => $list['charge_name'],
                'not_house_rate' => (intval($list['not_house_rate']) == 100 || empty($list['not_house_rate'])) ? '' : $list['not_house_rate'],
                'late_fee_reckon_day' => empty($list['late_fee_reckon_day']) ? '' : $list['late_fee_reckon_day'],
                'late_fee_top_day' => empty($list['late_fee_top_day']) ? '' : $list['late_fee_top_day'],
                'late_fee_rate' => empty($list['late_fee_rate']) ? '' : $list['late_fee_rate'],
                'is_prepaid' => $list['is_prepaid'],
                'rule_digit'=>''
            );
            if(isset($list['rule_digit']) && ($list['rule_digit']>=0)){
                $edit_data['rule_digit']=$list['rule_digit'];
            }
            $date = date('Y-m-d', $list['charge_valid_time']);
            $division = explode('-', $date);
            if (empty($list['unit_gage'])) {
                $edit_data['unit_gage_type'] = 1;
            } else {
                $edit_status['unit_gage_txt_status'] = true;
                $edit_data['unit_gage_type'] = 2;
                $edit_data['unit_gage_txt'] = $list['unit_gage'];
            }
            if (in_array($list['charge_type'], ['water', 'electric', 'gas'])) {
                //水电燃
                $edit_data['unit_price'] = $list['unit_price'];
                $edit_data['measure_unit'] = $list['measure_unit'];
                $edit_data['rate'] = empty($list['rate']) ? '' : $list['rate'];
                $dateType = 2;
            } elseif ($list['charge_type']=='park_new') {
                $edit_data['fees_type'] = $list['fees_type'];
                $edit_data['charge_price'] = $list['charge_price'];
                $edit_data['cyclicity_set'] = $list['cyclicity_set'];
                $edit_data['bill_create_set'] = $list['bill_create_set'];
                $edit_data['bill_arrears_set'] = $list['bill_arrears_set'];
                $edit_data['bill_type'] = $list['bill_type'];
                $park_info=$this->getTempRuleInfo($list);
               if (!empty($park_info)&&!empty($park_info['id'])){
                   unset($park_info['id']);
               }
                $edit_data=array_merge($edit_data,$park_info);
                $dateType = $list['bill_create_set'];
            }
            else {
                $edit_data['fees_type'] = $list['fees_type'];
                $edit_data['charge_price'] = $list['charge_price'];
                $edit_data['cyclicity_set'] = $list['cyclicity_set'];
                $edit_data['bill_create_set'] = $list['bill_create_set'];
                $edit_data['bill_arrears_set'] = $list['bill_arrears_set'];
                $edit_data['bill_type'] = $list['bill_type'];
                if (intval($list['cyclicity_set']) > 0) {
                    $edit_data['is_cyclicity_type_set'] = 1;
                    $edit_status['cyclicity_set_txt_status'] = true;
                } else {
                    $edit_data['is_cyclicity_type_set'] = 0;
                }
                $dateType = $list['bill_create_set'];
            }
            if ($list['charge_valid_time'] <= $time) {
                $edit_status['is_disabled'] = true;
            }
            $edit_data['charge_valid_time'] = date('Y-m-d', $list['charge_valid_time']);
           /* switch ($dateType) {
                case 1:
                    //年月日
                    if (($division[0] . $division[1] . $division[2]) <= date('Ymd', $time)) {
                        $edit_status['is_disabled'] = true;
                    }
                    $edit_data['charge_valid_time'] = date('Y-m-d', $list['charge_valid_time']);
                    break;
                case 2:
                    //年月
                    if (($division[0] . $division[1]) <= date('Ym', $time)) {
                        $edit_status['is_disabled'] = true;
                    }
                    $edit_data['charge_valid_time'] = date('Y-m', $list['charge_valid_time']);
                    break;
                case 3:
                    //年
                    if ($division[0] <= date('Y', $time)) {
                        $edit_status['is_disabled'] = true;
                    }
                    $edit_data['charge_valid_time'] = date('Y', $list['charge_valid_time']);
                    break;
                default:
                    throw new \think\Exception("请求参数格式错误");
            }*/
            $param = array(
                'village_id' => $param['village_id'],
                'type' => isset($param['type']) ? $param['type'] : '',
                'charge_project_id' => $list['charge_project_id']
            );
            $ruleParam = self::ruleParam($param);
            if ($list['fees_type'] == 2) {
                $ruleParam['is_unit_gage'] = true;
            } else {
                $ruleParam['is_unit_gage'] = false;
            }
            if ($list['is_prepaid'] == 2) {
                $ruleParam['is_prepaid_button'] = false;
            } else {
                $ruleParam['is_prepaid_button'] = true;
            }
            return ['edit_data' => $edit_data, 'edit_status' => $edit_status, 'show_data' => $ruleParam];
        }

    }

    /**
     * 删除项目规则 同步预缴周期
     * @param $param
     * @return \app\community\model\db\WorkMsgAuditInfo|bool
     * @author: liukezhu
     * @date : 2021/6/15
     */
    public function del($param)
    {
        $where[] = ['id', '=', $param['id']];
        $where[] = ['village_id', '=', $param['village_id']];
        $where[] = ['status', '<>', 4];
        $list = $this->HouseNewChargeRule->getOne($where, 'id,village_id,charge_name');
        if (!$list) {
            return false;
        }
        $data = array(
            'status' => 4,
            'update_time' => time(),
        );
        $dbHouseNewChargeRule = $this->HouseNewChargeRule->editFind(['id' => $list['id']], $data);
        if (!$dbHouseNewChargeRule) {
            return false;
        }
        $this->HouseNewChargePrepaid->editFind(['charge_rule_id' => $list['id'], 'village_id' => $list['village_id']], $data);
        $this->HouseNewChargeStandardBind->editFind(['rule_id' => $list['id'], 'village_id' => $list['village_id']], ['update_time' => time(), 'is_del' => 4]);
        $db_house_new_pay_order=new HouseNewPayOrder();
        $discard_reason='收费标准为【'. $list['charge_name'].'】已删除,删除时间为【'.date('Y-m-d H:i:s').'】';
        $db_house_new_pay_order->editFind(['rule_id' => $list['id'], 'village_id' => $list['village_id'],'is_paid'=>2,'is_discard'=>1], ['update_time' => time(), 'is_discard' => 2,'discard_reason'=>$discard_reason]);
        return true;
    }


    /**
     * 查询收费标准绑定的列表
     * @author:zhubaodi
     * @date_time: 2021/6/17 9:48
     */
    public function getStandardBindList($data)
    {
        if (empty($data['rule_id'])) {
            throw new \think\Exception("收费标准id不能为空");
        }
        $db_rule = new HouseNewChargeRule();
        $ruleInfo = $db_rule->getOne(['id' => $data['rule_id']]);
        if (empty($ruleInfo)) {
            throw new \think\Exception("收费标准信息不存在");
        }
        $db_subject = new HouseNewChargeNumber();
        $subjectInfo = $db_subject->get_one(['id' => $ruleInfo['subject_id']]);
        if (empty($subjectInfo)) {
            throw new \think\Exception("收费科目信息不存在");
        }
        $where[] = ['b.rule_id', '=', $data['rule_id']];
        $where[] = ['b.village_id', '=', $data['village_id']];
        $where[] = ['b.bind_type', '=', $data['bind_type']];
        $where[] = ['b.is_del', '=', 1];


        $db_bind = new HouseNewChargeStandardBind();
        if ($data['bind_type'] == 1) {
            if (isset($data['vecancy_id']) && !empty($data['vecancy_id'])) {
               // $where[] = ['b.vacancy_id', '=', $data['vecancy_id'][3]];
                if (isset($data['vecancy_id'][3])){
                    $where[]=['b.vacancy_id','=',$data['vecancy_id'][3]];
                }elseif (isset($data['vecancy_id'][2])){
                    $where[]=['v.layer_id','=',$data['vecancy_id'][2]];
                }elseif (isset($data['vecancy_id'][1])){
                    $where[]=['v.floor_id','=',$data['vecancy_id'][1]];
                } else{
                    $where[]=['v.single_id','=',$data['vecancy_id'][0]];
                }
            }
            $where[] = ['v.is_del', '=', 0];
            $count = $db_bind->getCount_vecancy($where);
            $bindList = $db_bind->getLists($where, 'b.*,s.single_name,f.floor_name,l.layer_name,v.room', $data['page'], $data['limit']);
        } else {
            if (isset($data['garage_id']) && !empty($data['garage_id'])) {
                $where[] = ['b.garage_id', '=', $data['garage_id']];
            }
            if (isset($data['position_num']) && !empty($data['position_num'])) {
                    $where[] = ['pp.position_num', 'like','%'.$data['position_num'].'%'];
            }
           //  print_r($where);exit;
            $count = $db_bind->getBindCount($where);
            $bindList = $db_bind->getBindList($where, 'b.*,pp.position_num,pg.garage_num', $data['page'], $data['limit']);
        }

        if (!empty($bindList)){
            $bindList=$bindList->toArray();
            if (!empty($bindList)){
                foreach ($bindList as &$v){
                    if (empty($v['order_add_time'])){
                        $v['order_add_time']='--';
                    }else{

                        $v['order_add_time']=date('Y-m-d',$v['order_add_time']);
                    }
                    if (in_array($subjectInfo['charge_type'],['electric','gas','water'])){
                        $v['date_status']='--';
                    }else{
                        if ($v['order_add_type']==1)
                        {
                            $v['date_status']='按日生成';
                        }elseif ($v['order_add_type']==2){
                            $v['date_status']='按月生成';
                        }elseif ($v['order_add_type']==3){
                            $v['date_status']='按年生成';
                        }
                    }
                }
            }
        }

        // print_r($bindList);exit;
        $data1 = [];
        $data1['count'] = $count;
        $data1['total_limit'] = $data['limit'];
        $data1['list'] = $bindList;
        return $data1;
    }

    /**
     * 添加收费标准绑定
     * @author:zhubaodi
     * @date_time: 2021/6/17 9:48
     */
    public function addStandardBind($data)
    {
        if (empty($data['rule_id'])) {
            throw new \think\Exception("收费标准id不能为空");
        }
        if (empty($data['village_id'])) {
            throw new \think\Exception("小区id不能为空");
        }
        if (empty($data['bind_type'])) {
            throw new \think\Exception("绑定类型不能为空");
        }


        $db_rule = new HouseNewChargeRule();
        $ruleInfo = $db_rule->getOne(['id' => $data['rule_id']]);
        if (empty($ruleInfo)) {
            throw new \think\Exception("收费标准信息不存在，无法添加绑定");
        }


        if (!isset($data['order_add_time']) || empty($data['order_add_time'])) {
            $data['order_add_time'] = 0;
        } else {
           /*if($ruleInfo['bill_create_set']==2){
                $data['order_add_time']=$data['order_add_time'].'-1';
            }elseif($ruleInfo['bill_create_set']==3){
                $data['order_add_time']=$data['order_add_time'].'-1-1';
            }*/
            $data['order_add_time'] = strtotime($data['order_add_time'].' 00:00:00');
        }
        if (!isset($data['custom_value']) || empty($data['custom_value'])) {
            $data['custom_value'] = '';
        }
        $db_bind = new HouseNewChargeStandardBind();

        if ($data['bind_type'] == 1) {
            if (isset($data['single_id']) && empty($data['single_id'])) {
                throw new \think\Exception("楼栋id不能为空");
            }
            if (isset($data['layer_id']) && empty($data['layer_id'])) {
                throw new \think\Exception("楼层id不能为空");
            }

            $single_service = new HouseVillageSingleService();
            // 房间ID
            $vacancy_id = [];
            // 根据收费标准获取所有已绑定的车位对应的业主信息
            $userBind = $single_service->getPositionToVacancy($data['rule_id'],'vacancy_id');
            if(!empty($userBind)){
                $vacancy_id = array_column($userBind,'vacancy_id');
            }
            if (isset($data['vacancy_id']) && empty($data['vacancy_id'])) {
                $where[] = ['status', 'in', '1,2,3'];
                $where[] = ['layer_id', '=', $data['layer_id']];
                if(!empty($vacancy_id)){
                    $where[] = ['pigcms_id', 'not in', $vacancy_id];
                }
                // 查询房间号
                $vacancy = new HouseVillageUserVacancy();
                $list = $vacancy->getList($where, 'pigcms_id as id ,room as name,pigcms_id,room,layer_id');
                if (empty($list)) {
                    throw new \think\Exception("房间id不能为空");
                }
                $list = $list->toArray();
                if (empty($list)) {
                    throw new \think\Exception("房间id不能为空");
                }
                foreach ($list as $v) {
                    $bindInfo = $db_bind->getOne(['rule_id' => $data['rule_id'], 'vacancy_id' => $v['pigcms_id'], 'is_del' => 1]);
                    if (!empty($bindInfo)) {
                        throw new \think\Exception("房间已绑定该消费标准");
                    }
                    if (!empty($data['order_add_time']) && $data['order_add_time'] < $ruleInfo['charge_valid_time']) {
                        throw new \think\Exception("账单生成时间不能小于收费标准生效时间");
                    }
                    if (empty($data['order_add_time'])) {
                        $ruleInfo['bill_create_set'] = 0;
                    }
                    $bind_data = [
                        'rule_id' => $data['rule_id'],
                        'project_id' => $ruleInfo['charge_project_id'],
                        'village_id' => $data['village_id'],
                        'single_id' => $data['single_id'],
                        'floor_id' => $data['floor_id'],
                        'layer_id' => $data['layer_id'],
                        'vacancy_id' => $v['id'],
                        'bind_type' => $data['bind_type'],
                        'order_add_time' => $data['order_add_time'],
                        'order_add_type' => $ruleInfo['bill_create_set'],
                        'custom_value' => $data['custom_value'],
                        'charge_valid_time' => $ruleInfo['charge_valid_time'],
                        'add_time' => time(),
                        'update_time' => time(),
                        'is_del' => 1,
                    ];
                    $id = $db_bind->addOne($bind_data);
                }
            } else {
                if(!empty($vacancy_id) && in_array($data['vacancy_id'],$vacancy_id)){
                    throw new \think\Exception("该收费标准已绑定了该房间对应的车位，不能再次绑定房间");
                }
                $bindInfo = $db_bind->getOne(['rule_id' => $data['rule_id'], 'vacancy_id' => $data['vacancy_id'], 'is_del' => 1]);
                if (!empty($bindInfo)) {
                    throw new \think\Exception("房间已绑定该消费标准");
                }
                // print_r($ruleInfo['charge_valid_time']);echo '<pre>';
                //  print_r($data['order_add_time']);exit;
                if (!empty($data['order_add_time']) && $data['order_add_time'] < $ruleInfo['charge_valid_time']) {
                    throw new \think\Exception("账单生成时间不能小于收费标准生效时间");
                }
                /*if (empty($data['order_add_time'])) {
                    $ruleInfo['bill_create_set'] = 0;
                }*/
                $bind_data = [
                    'rule_id' => $data['rule_id'],
                    'project_id' => $ruleInfo['charge_project_id'],
                    'village_id' => $data['village_id'],
                    'single_id' => $data['single_id'],
                    'floor_id' => $data['floor_id'],
                    'layer_id' => $data['layer_id'],
                    'vacancy_id' => $data['vacancy_id'],
                    'bind_type' => $data['bind_type'],
                    'order_add_time' => $data['order_add_time'],
                    'order_add_type' => $ruleInfo['bill_create_set'],
                    'custom_value' => $data['custom_value'],
                    'charge_valid_time' => $ruleInfo['charge_valid_time'],
                    'add_time' => time(),
                    'update_time' => time(),
                    'is_del' => 1,
                    'cycle'=>isset($data['cycle'])?$data['cycle']:1,
                ];
                $id = $db_bind->addOne($bind_data);
            }

        } else {
            if (empty($data['garage_id'])) {
                throw new \think\Exception("车库id不能为空");
            }
            if (empty($data['position_id'])) {
                throw new \think\Exception("车位id不能为空");
            }

            $parking_service = new HouseVillageParkingService();
            // 房间ID
            $position_id = [];
            // 根据收费标准获取所有已绑定的车位对应的业主信息
            $userBind = $parking_service->getVacancyToPosition($data['rule_id']);
            if(!empty($userBind)){
                $position_id = array_column($userBind,'position_id');
            }
            if(!empty($position_id) && in_array($data['position_id'],$position_id)){
                throw new \think\Exception("该收费标准已绑定了该车位对应的房间，不能再次绑定车位");
            }

            $bindInfo = $db_bind->getOne(['rule_id' => $data['rule_id'], 'position_id' => $data['position_id'], 'is_del' => 1]);
            if (!empty($bindInfo)) {
                throw new \think\Exception("车位已绑定该消费标准");
            }
            /*if (empty($data['order_add_time'])) {
                $ruleInfo['bill_create_set'] = 0;
            }*/
            $bind_data = [
                'rule_id' => $data['rule_id'],
                'project_id' => $ruleInfo['charge_project_id'],
                'village_id' => $data['village_id'],
                'garage_id' => $data['garage_id'],
                'position_id' => $data['position_id'],
                'bind_type' => $data['bind_type'],
                'order_add_time' => $data['order_add_time'],
                'order_add_type' => $ruleInfo['bill_create_set'],
                'custom_value' => $data['custom_value'],
                'charge_valid_time' => $ruleInfo['charge_valid_time'],
                'add_time' => time(),
                'update_time' => time(),
                'is_del' => 1,
            ];
            $id = $db_bind->addOne($bind_data);
        }
        //  print_r($bind_data);exit;

        if ($id < 1) {
            throw new \think\Exception("绑定失败");
        }
        return $id;
    }

    /**
     * 批量添加收费标准绑定
     * @author:zhubaodi
     * @date_time: 2021/6/17 9:48
     */
    public function addAllStandardBind($data)
    {
        if (empty($data['rule_id'])) {
            throw new \think\Exception("收费标准id不能为空");
        }
        if (empty($data['village_id'])) {
            throw new \think\Exception("小区id不能为空");
        }

        $ids = [];
        $db_rule = new HouseNewChargeRule();
        $ruleInfo = $db_rule->getOne(['id' => $data['rule_id']]);
        if (empty($ruleInfo)) {
            throw new \think\Exception("收费标准信息不存在，无法添加绑定");
        }
        $db_number = new HouseNewChargeNumber();
        $numberInfo = $db_number->get_one(['id' => $ruleInfo['subject_id']]);
        if (empty($numberInfo)) {
            throw new \think\Exception("收费科目信息不存在，无法添加绑定");
        }

        $numberIds = $db_number->getColumn(['property_id' => $numberInfo['property_id'],'charge_type'=>$numberInfo['charge_type']],'id');
        $db_project = new HouseNewChargeProject();
        $project_where=[
            ['village_id' ,'=', $data['village_id']],
            ['subject_id','in',$numberIds],
            ['id','<>',$ruleInfo['charge_project_id']],
        ];
        $projectIds = $db_project->getColumn($project_where,'id');
        if (!isset($data['order_add_time']) || empty($data['order_add_time'])) {
            $data['order_add_time'] = 0;
        } else {
            $data['order_add_time'] = strtotime($data['order_add_time'].' 00:00:00');
        }
        if (!isset($data['custom_value']) || empty($data['custom_value'])) {
            $data['custom_value'] = '';
        }
        $db_bind = new HouseNewChargeStandardBind();
        $service_house_village_user_vacancy = new HouseVillageUserVacancyService();
        $service_house_parking = new HouseVillageParkingService();
        if (!empty($data['order_add_time']) && $data['order_add_time'] < $ruleInfo['charge_valid_time']) {
            throw new \think\Exception("账单生成时间需大于收费标准生效时间");
        }

        $db_house_village_info = new HouseVillageInfo();
        $contract_time=$db_house_village_info->getOne(['village_id'=>$data['village_id']],'contract_time_start,contract_time_end,village_id');
        if (!empty($data['order_add_time'])&&$contract_time['contract_time_end']>1&&$data['order_add_time'] > $contract_time['contract_time_end']) {
            throw new \think\Exception("账单生成时间不能大于合同到期时间");
        }
        if (!empty($data['order_add_time'])&&$contract_time['contract_time_start']>1&&$data['order_add_time'] < $contract_time['contract_time_start']) {
            throw new \think\Exception("账单生成时间不能小于合同开始时间");
        }
        /*if (empty($data['order_add_time'])) {
            $ruleInfo['bill_create_set'] = 0;
        }*/
        if (empty($data['cycle'])){
            $data['cycle']=1;
        }
        if (!empty($ruleInfo['cyclicity_set'])&&$ruleInfo['cyclicity_set']<$data['cycle']){
            throw new \think\Exception("收费周期不能大于收费标准的自定义周期");
        }
        if (!empty($data['pigcms_id'])) {
            $single_service = new HouseVillageSingleService();
            // 房间ID
            $vacancy_id = [];
            // 根据收费标准获取所有已绑定的车位对应的业主信息
            $userBind = $single_service->getPositionToVacancy($data['rule_id'],'vacancy_id');
            if(!empty($userBind)){
                $vacancy_id = array_column($userBind,'vacancy_id');
            }
            fdump_api([$data['pigcms_id'],$vacancy_id],'addAllStandardBind_0712',1);
            foreach ($data['pigcms_id'] as $v) {
                // 判断该房间对应的车位是否已绑定了该收费规则
                if(!empty($vacancy_id) && in_array($v,$vacancy_id)){
                    continue;
                }
                fdump_api([$v,$projectIds],'addAllStandardBind_0712',1);
                $bindInfo = $db_bind->getOne(['rule_id' => $data['rule_id'], 'vacancy_id' => $v, 'is_del' => 1]);
                if (!empty($bindInfo)) {
                    continue;
                    //  throw new \think\Exception("房间已绑定该消费标准");
                }
                fdump_api([$v,$bindInfo],'addAllStandardBind_0712',1);
                $vacancy_info = $service_house_village_user_vacancy->getUserVacancyInfo(['pigcms_id' => $v, 'is_del' => 0], 'village_id,single_id,floor_id,layer_id,housesize');
                if (empty($vacancy_info)) {
                    continue;
                    //  throw new \think\Exception("房间已绑定该消费标准");
                }
                fdump_api([$v,$vacancy_info],'addAllStandardBind_0712',1);
                if($vacancy_info['village_id'] != $data['village_id']){
                    //不是同一小区的
                    continue;
                }
                fdump_api([$v,$ruleInfo,$vacancy_info['village_id'],$data['village_id']],'addAllStandardBind_0712',1);
                // 判断该房间的车位号是否已绑定
                if($ruleInfo['fees_type'] == 2 && empty($ruleInfo['unit_gage'])){
                    $data['custom_value'] = $vacancy_info['housesize']?$vacancy_info['housesize']:1;
                }
                $data['single_id'] = $vacancy_info['single_id'];
                $data['floor_id'] = $vacancy_info['floor_id'];
                $data['layer_id'] = $vacancy_info['layer_id'];
                $bind_data = [
                    'rule_id' => $data['rule_id'],
                    'project_id' => $ruleInfo['charge_project_id'],
                    'village_id' => $data['village_id'],
                    'single_id' => $data['single_id'],
                    'floor_id' => $data['floor_id'],
                    'layer_id' => $data['layer_id'],
                    'vacancy_id' => $v,
                    'bind_type' => 1,
                    'order_add_time' => $data['order_add_time'],
                    'order_add_type' => $ruleInfo['bill_create_set'],
                    'custom_value' => $data['custom_value'],
                    'charge_valid_time' => $ruleInfo['charge_valid_time'],
                    'add_time' => time(),
                    'update_time' => time(),
                    'is_del' => 1,
                    'cycle'=>$data['cycle'],
                ];
                fdump_api([$bind_data],'addAllStandardBind_0712',1);
                $id = $db_bind->addOne($bind_data);
                fdump_api([$id],'addAllStandardBind_0712',1);
                if ($id > 0) {
                    $ids['vacancy'][] = $id;
                    if ($data['order_add_time']<time()){
                        $condition[] = ['b.id','=',$id];
                        $data = (new HouseNewCashierService())->getBindList($condition,'p.type,b.*,r.bill_type,p.name,r.unit_price,r.rate,r.not_house_rate,r.unit_gage,r.fees_type,n.charge_type',0);
                        if (!empty($data)){
                            $data=$data->toArray();
                        }
                        if (!empty($data)){
                            $queuData = $data[0];
                            $this->laterLogInQueue($queuData);
                        }
                    }

                }

            }
        }
        if (!empty($data['position_id'])) {
            $parking_service = new HouseVillageParkingService();
            // 房间ID
            $position_id = [];
            // 根据收费标准获取所有已绑定的车位对应的业主信息
            $userBind = $parking_service->getVacancyToPosition($data['rule_id']);
            if(!empty($userBind)){
                $position_id = array_column($userBind,'position_id');
            }
            foreach ($data['position_id'] as $v) {
                // 判断该车位对应的房间是否已绑定了该收费规则
                if(!empty($position_id) && in_array($v,$position_id)){
                    continue;
                }
                $bindInfo = $db_bind->getOne(['rule_id' => $data['rule_id'], 'position_id' => $v, 'is_del' => 1]);
                if (!empty($bindInfo)) {
                    continue;
                    //   throw new \think\Exception("车位已绑定该消费标准");
                }
                $garage_info = $service_house_parking->getParkingPositionDetail(['pp.position_id' => $v], 'pp.position_num,pg.garage_num,pp.garage_id');
                $data['garage_id'] = $garage_info['detail']['garage_id'];
                $bind_data = [
                    'rule_id' => $data['rule_id'],
                    'project_id' => $ruleInfo['charge_project_id'],
                    'village_id' => $data['village_id'],
                    'garage_id' => $data['garage_id'],
                    'position_id' => $v,
                    'bind_type' => 2,
                    'order_add_time' => $data['order_add_time'],
                    'order_add_type' => $ruleInfo['bill_create_set'],
                    'custom_value' => $data['custom_value'],
                    'charge_valid_time' => $ruleInfo['charge_valid_time'],
                    'add_time' => time(),
                    'update_time' => time(),
                    'is_del' => 1,
                    'cycle'=>$data['cycle'],
                ];
                $id = $db_bind->addOne($bind_data);
                if ($id > 0) {
                    $ids['position'][] = $id;
                    if ($data['order_add_time']<time()){
                        $condition[] = ['b.id','=',$id];
                        $data = (new HouseNewCashierService())->getBindList($condition,'p.type,b.*,r.bill_type,p.name,r.unit_price,r.rate,r.not_house_rate,r.unit_gage,r.fees_type,n.charge_type',0);
                        if (!empty($data)){
                            $data=$data->toArray();
                        }
                        if (!empty($data)){
                            $queuData = $data[0];
                            $this->laterLogInQueue($queuData);
                        }
                    }
                }
            }

        }
        fdump_api([$ids],'addAllStandardBind_0712',1);
        if (empty($ids)||(isset($ids['vacancy'])&&empty($ids['vacancy']))){
            throw new \think\Exception("绑定失败,对应房间已绑定");
        }
        if (empty($ids)||(isset($ids['position'])&&empty($ids['position']))){
            throw new \think\Exception("绑定失败，对应车位已绑定");
        }
        /*if (empty($ids['vacancy']) && empty($ids['position'])) {
            throw new \think\Exception("绑定失败");
        }*/
        fdump_api([$ids],'addAllStandardBind_0712',1);
        return $ids;
    }


    /**
     * 删除收费标准绑定
     * @author:zhubaodi
     * @date_time: 2021/6/17 9:48
     */
    public function delStandardBind($data)
    {
        if (empty($data['bind_id'])) {
            throw new \think\Exception("收费标准绑定id不能为空");
        }
        $where[] = ['id', '=', $data['bind_id']];
        $where[] = ['is_del', '=', 1];

        $db_bind = new HouseNewChargeStandardBind();
        $bindInfo = $db_bind->getOne($where);
        if (empty($bindInfo)) {
            throw new \think\Exception("绑定信息不存在，无法解绑");
        }
        $res = $db_bind->saveOne($where, ['is_del' => 4]);
        return $res;
    }



    /**
     * 校验收费标准有效期
     * @author: liukezhu
     * @date : 2021/9/15
     * @param $project_id  收费项目id
     * @param $rule_id     收费标准id
     * @param $bind_id
     * @param $bind_type
     * @return bool
     */
    public function checkChargeValid($project_id,$rule_id,$bind_id,$bind_type){
        $where[] = ['is_del', '=', 1];
        $where[] = ['project_id', '=', $project_id];
        //1:绑定房间 2:绑定车位
        if($bind_type == 1){
            $where[] = ['vacancy_id', '=', $bind_id];
        }else{
            $where[] = ['position_id', '=', $bind_id];
        }
        $time=time();
        $status=false;
        $bind_list=$this->HouseNewChargeStandardBind->getLists1($where,'project_id,rule_id,charge_valid_time','charge_valid_time desc',0,2);
        if(empty($bind_list)){
           return $status;
        }
        $rule_ids=0;
        if(count($bind_list) == 1){
            if($bind_list[0]['charge_valid_time'] <= $time ){
                $rule_ids=$bind_list[0]['rule_id'];
            }
        }else{
            $where[] = ['charge_valid_time', '<=', $time];
            $bind_list=$this->HouseNewChargeStandardBind->getLists1($where,'project_id,rule_id,charge_valid_time','charge_valid_time desc',0,2);
            foreach ($bind_list as $v){
                if($v['charge_valid_time'] <= $time){
                    $rule_ids=$v['rule_id'];
                    break;
                }
            }
        }
        if(intval($rule_ids) == intval($rule_id)){
            $status=true;
        }
        return $status;

    }

    /**
     * 获取绑定详情
     * @param array $where
     * @param bool $field
     * @return mixed
     * @author lijie
     * @date_time 2021/06/22
     */
    public function getBindDetail($where = [], $field = true)
    {
        $data = $this->HouseNewChargeStandardBind->getOne($where, $field);
        return $data;
    }

    /**
     *
     * @param array $where
     * @param bool $field
     * @return mixed
     * @author lijie
     * @date_time 2021/06/22
     */
    public function getCallInfo($where = [], $field = true)
    {
        $data = $this->HouseNewChargeRule->getDetail($where, $field);
        return $data;
    }

    public function getRuleInfo($id)
    {
        if (empty($id)) {
            throw new \think\Exception("收费标准id不能为空");
        }
        $db_rule = new HouseNewChargeRule();
        $ruleInfo = $db_rule->getOne(['id' => $id]);
        if (empty($ruleInfo)) {
            throw new \think\Exception("收费标准信息不存在");
        }
        $ruleInfo = $ruleInfo->toArray();
        $db_project = new HouseNewChargeProject();
        $db_house_new_charge_number = new HouseNewChargeNumber();
        $projectInfo = $db_project->getOne(['id' => $ruleInfo['charge_project_id']]);
        if (empty($projectInfo)) {
            throw new \think\Exception("收费项目信息不存在");
        }
        $numberInfo =$db_house_new_charge_number->get_one(['id'=>$projectInfo['subject_id']]);
        $ruleInfo['charge_valid_time1'] = date('Y-m-d', $ruleInfo['charge_valid_time']);
        $ruleInfo['charge_type'] = $projectInfo['type'];
        $ruleInfo['project_name'] = $projectInfo['name'];
        if ($numberInfo['charge_type']=='deposit_new'){
            $ruleInfo['charge_type'] = 1;
        }else{
            $ruleInfo['charge_type'] = $projectInfo['type'];
        }
        $ruleInfo['order_type'] = $numberInfo['charge_type'];

        // 详情
        $param = array(
            'village_id' => $ruleInfo['village_id'],
            'charge_project_id' => $ruleInfo['charge_project_id']
        );

        $ruleParam = self::ruleParam($param);
        if ($ruleInfo['fees_type'] == 2) {
            $ruleParam['is_unit_gage'] = true;
        } else {
            $ruleParam['is_unit_gage'] = false;
        }
        if ($ruleInfo['is_prepaid'] == 2) {
            $ruleParam['is_prepaid_button'] = false;
        } else {
            $ruleParam['is_prepaid_button'] = true;
        }
        $ruleInfo['ruleParam'] = $ruleParam;
        $ruleArr = [
            'charge_name' => [
                'title' => '收费标准名称'
            ],
            'fees_type' => [
                'title' => '计费模式',
                '0' => '',
                '1' => '固定费用',
                '2' => '单价计量单位',
                '3' => '临时车收费标准',
                '4' => '月租车收费标准'
            ],
            'unit_gage' => [
                'title' => '计量单位'
            ],
            'charge_price' => [
                'title' => '收费金额'
            ],
            'cyclicity_set' => [
                'title' => '周期性费用设置',
                '0' => '无限期'
            ],
            'unit_price' => [
                'title' => '计费单价'
            ],
            'rate' => [
                'title' => '倍率'
            ],
            'bill_create_set' => [
                'title' => '账单生成周期设置',
                '0' => '',
                '1' => '按日生成',
                '2' => '按月生成',
                '3' => '按年生成'
            ],
            'bill_arrears_set' => [
                'title' => '账单欠费模式',
                '0' => '',
                '1' => '预生成',
                '2' => '后生成'
            ],
            'bill_type' => [
                'title' => '生成账单模式',
                '0' => '',
                '1' => '手动生成',
                '2' => '自动生成'
            ],
            'is_prepaid' => [
                'title' => '是否支持预缴',
                '0' => '',
                '1' => '支持',
                '2' => '不支持'
            ],
            'not_house_rate' => [
                'title' => '未入住房屋折扣'
            ],
            'charge_valid_time' => [
                'title' => '费用标准生效时间'
            ]
        ];
        $ruleArr2 = [
            'late_fee_reckon_day' => [
                'title' => '计算时间'
            ],
            'late_fee_top_day' => [
                'title' => '费用收取封顶天数'
            ],
            'late_fee_rate' => [
                'title' => '滞纳金收取比例（每天）'
            ]
        ];
        $special_arr = ['fees_type','bill_create_set','bill_arrears_set','bill_type','is_prepaid','cyclicity_set'];
        foreach ($ruleInfo as $key => $val){
            if(isset($ruleArr[$key])){
                if ($key  == 'charge_valid_time'){
                    $value = $ruleInfo['charge_valid_time1'];
                }elseif ($key  == 'not_house_rate' || $key  == 'rate'){
                    $value = $val.'%';
                }elseif ($key == 'charge_price' || $key == 'unit_price'){
                    $value = $val.'元';
                }elseif(($key  == 'cyclicity_set' && $val != 0) || !in_array($key,$special_arr) ){
                    $value = $val;
                }else{
                    $value = isset($ruleArr[$key][$val]) ? $ruleArr[$key][$val]:0;
                }
                $is_show = true;
                if(isset($ruleParam['is_'.$key])){
                    $is_show = $ruleParam['is_'.$key];
                }
                if($key == 'cyclicity_set'){
                    $is_show = $ruleParam['is_cyclicity_type_set'];
                }
                $temp = [
                    'title' => $ruleArr[$key]['title'],
                    'value' => $value,
                    'is_show' => $is_show // 是否展示
                ];
                $ruleInfo['ruleList'][] = $temp;
            }
            if(isset($ruleArr2[$key])){
                if($key == 'late_fee_reckon_day'){
                    $v = '账单生成后'. $val .'（天）开始计算滞纳金';
                    if($val == 0){
                        $v = '未设置滞纳金';
                    }
                }elseif ($key == 'late_fee_rate'){
                    $v = $val.'%';
                }else{
                    $v = $val;
                }
                $temp = [
                    'title' => $ruleArr2[$key]['title'],
                    'value' => $v,
                ];
                $ruleInfo['ruleLateList'][] = $temp;
            }
        }

        return $ruleInfo;
    }

    /**
     * 收费标准详情
     * @param array $where
     * @param bool $field
     * @param int $room_id
     * @param int $position_id
     * @return array|\think\Model|null
     * @author lijie
     * @date_time 2021/07/26
     */
    public function get_rule_info($where = [], $field = true, $room_id = 0, $position_id = 0)
    {
        $db_rule = new HouseNewChargeRule();
        $db_house_new_pay_order = new HouseNewPayOrder();
        $service_house_village_user_vacancy = new HouseVillageUserVacancyService();
        $service_house_new_charge_rule = new HouseNewChargeRuleService();
        $ruleInfo = $db_rule->getOne($where, $field);
        if ($ruleInfo) {
            if (!$position_id && $room_id) {
                $whereArrTmp=array();
                $whereArrTmp[]=array('pigcms_id','=',$room_id);
                $whereArrTmp[]=array('user_status','=',2);  // 2未入住
                $whereArrTmp[]=array('status','in',[1,2,3]);
                $whereArrTmp[]=array('is_del','=',0);
                $vacancy_info = $service_house_village_user_vacancy->getUserVacancyInfo($whereArrTmp, 'user_status');
                $not_house_rate = 1;
                if($vacancy_info && !$vacancy_info->isEmpty()){
                    $vacancy_info = $vacancy_info->toArray();
                    if(!empty($vacancy_info)){
                        $not_house_rate = $ruleInfo['not_house_rate']/100;
                    }
                }
                $projectBindInfo = $service_house_new_charge_rule->getBindDetail(['project_id' => $ruleInfo['charge_project_id'], 'rule_id' => $ruleInfo['id'], 'vacancy_id' => $room_id]);
            } else {
                $not_house_rate = 1;
                $projectBindInfo = $service_house_new_charge_rule->getBindDetail(['project_id' => $ruleInfo['charge_project_id'], 'rule_id' => $ruleInfo['id'], 'position_id' => $position_id]);
            }
            if (isset($projectBindInfo) && !empty($projectBindInfo['custom_value'])) {
                $custom_value = $projectBindInfo['custom_value'];
            } else {
                $custom_value = 1;
            }
            if ($ruleInfo['fees_type'] == 2) {
                $ruleInfo['money'] = $ruleInfo['unit_price'] * $ruleInfo['rate'] * $custom_value * $not_house_rate;
                if(empty($ruleInfo['unit_gage'])){
                    $ruleInfo['custom_value'] = $custom_value.'m²';
                    $ruleInfo['unit_gage'] = '房屋面积';
                }else{
                    $ruleInfo['custom_value'] = $custom_value;
                }
            } else {
                $ruleInfo['money'] = $ruleInfo['unit_price'] * $ruleInfo['rate'] * $not_house_rate;
                $ruleInfo['custom_value'] = 1;
            }
            if ($ruleInfo['bill_create_set'] == 1) {
                $ruleInfo['unit_price'] = $ruleInfo['unit_price'] . '元/日';
                $ruleInfo['money'] = $ruleInfo['money'] . '元/日';
            } elseif ($ruleInfo['bill_create_set'] == 2) {
                $ruleInfo['unit_price'] = $ruleInfo['unit_price'] . '元/月';
                $ruleInfo['money'] = $ruleInfo['money'] . '元/月';
            } else {
                $ruleInfo['unit_price'] = $ruleInfo['unit_price'] . '元/年';
                $ruleInfo['money'] = $ruleInfo['money'] . '元/年';
            }
            if ($position_id)
                $res = $db_house_new_pay_order->get_one(['is_paid' => 1, 'is_refund' => 1, 'is_discard' => 1, 'position_id' => $position_id, 'project_id' => $ruleInfo['charge_project_id']], 'service_end_time,order_type');
            else
                $res = $db_house_new_pay_order->get_one(['is_paid' => 1, 'is_refund' => 1, 'is_discard' => 1, 'room_id' => $room_id, 'project_id' => $ruleInfo['charge_project_id'],'position_id'=>0], 'service_end_time,order_type');
            if ($res){
                $ruleInfo['service_end_time'] = $res['service_end_time'];
                $ruleInfo['order_type']=$res['order_type'];
            }else{
                $ruleInfo['service_end_time'] = time();
                //针对查询不到order_type 通过收费项目查询order_type
                $rel=$this->HouseNewChargeProject->getProjectColumn([
                    ['p.id','=',$ruleInfo['charge_project_id']]
                ], 'c.charge_type');
                if($rel){
                    $ruleInfo['order_type']=$rel[0];
                }
            }
            if($room_id){
                $rel=(new HouseNewOrderLog())->getOne([
                    ['order_type','=',$ruleInfo['order_type']],
                    ['room_id','=',$room_id]
                ],'service_end_time');
                if($rel){
                    $ruleInfo['service_end_time']=$rel['service_end_time'];
                }
            }
            if ($ruleInfo['bill_create_set'] == 1) {
                $ruleInfo['service_end_time'] = date('Y-m-d',$ruleInfo['service_end_time']);
            } elseif ($ruleInfo['bill_create_set'] == 2) {
                $ruleInfo['service_end_time'] = date('Y-m',$ruleInfo['service_end_time']);
            } else {
                $ruleInfo['service_end_time'] = date('Y',$ruleInfo['service_end_time']);
            }
        }
        return $ruleInfo;
    }


    /**
     * 获取有效收费规则
     * @param $project_id 收费项目id
     * @return int
     * @author: liukezhu
     * @date : 2021/8/16
     */
    public function getValidChargeRule($project_id)
    {
        $where[] = ['status', '=', 1];
        $where[] = ['charge_project_id', '=', $project_id];
        $where[] = ['charge_valid_time', '<=', time()];
        $list = $this->HouseNewChargeRule->getList($where, 'id', 'charge_valid_type asc,charge_valid_time desc',0,2)->toArray();
        $id = 0;
        if (isset($list[0]['id']) && !empty($list[0]['id'])) {
            $id = $list[0]['id'];
        }
        return $id;
    }

    /**
     * 根据楼栋楼层获取房间列表
     * @author:zhubaodi
     * @date_time: 2021/9/3 15:58
     */
    public function getVacancyList($data)
    {
        if (empty($data)) {
            return ['code' => 1003,'msg' => '请选择房间！'];
        }
        $vacancy = new HouseVillageUserVacancy();
        $vacancy_id=[];
        $is_break = false;
        $msg = '请选择需要绑定的楼栋！';
        foreach ($data as $v) {
            if(!isset($v['single_id'])){
                $is_break = true;
                break;
            }

            if ((!isset($v['layer_id']) || empty($v['layer_id'])) && !empty($v['single_id'])) { // 不选楼层，默认是选中所有楼层 single_id
                $where = [];
                $where[] = ['single_id', '=', $v['single_id']];
                $where[] = ['status', '=', 1];
                // 查询楼层
                $village_layer = new HouseVillageLayer();
                $layerList = $village_layer->getList($where, 'id');
                if($layerList && !$layerList->isEmpty()){
                    $v['layer_id'] = array_column($layerList->toArray(),'id');
                }
            }
            if(!empty($v['layer_id'])){
                $layer=implode(',',$v['layer_id']);
                $where = [];
                $where[] = ['status', 'in', '1,2,3'];
                $where[] = ['layer_id', 'in', $layer];
                // 查询房间号
                $list = $vacancy->getList($where, 'pigcms_id as id ,room as name,pigcms_id,room,layer_id');
                if (!empty($list)){
                    $list=$list->toArray();
                    if (!empty($list)){
                        foreach ($list as $vv){
                            $vacancy_id[]=$vv['pigcms_id'];
                        }
                    }
                }
            }else{
                $is_break = true;
                break;
            }

        }
        if($is_break){
            return ['code' => 1003,'msg' => $msg];
        }
        return $vacancy_id;
    }

    /**
     * 获取收费项目按日收费的收费标准列表
     * @author lijie
     * @date_time 2021/11/10
     * @param array $where
     * @param bool $field
     * @param string $order
     * @return mixed
     */
    public function getRuleListOfDay($where=[],$field=true,$order='charge_valid_time DESC')
    {
        $data = $this->HouseNewChargeRule->getList($where,$field,$order);
        return $data;
    }

    /**
     * 根据收费项目获取关联的收费标准总数
     * @param $param
     * @return int
     * @author cc
     */
    public function getChargeCountByProjectId($param)
    {
        $where['village_id'] =  $param['village_id'];
        $where['charge_project_id'] = $param['charge_project_id'];
        $where['status'] = ['in','1,2']; //排除假删除
        $count = $this->HouseNewChargeRule->getCount($where);
        return (int)$count;
    }

    public function getHouseVillageInfo($where=[],$field=true)
    {
        $db_house_village_info = new HouseVillageInfo();
        $data = $db_house_village_info->getOne($where,$field);
        return $data;
    }

    //todo 通过收费项目id 房间id  获取绑定房屋的收费标准id
    public function getStandardBind($project_id,$vacancy_id)
    {
        $where[] = ['is_del', '=', 1];
        $where[] = ['project_id', '=', $project_id];
        $where[] = ['vacancy_id', '=', $vacancy_id];
        $where[] = ['charge_valid_time', '<=', time()];
        $list = $this->HouseNewChargeStandardBind->getLists1($where, 'rule_id', 'charge_valid_time desc',0,2)->toArray();
        $id = 0;
        if (isset($list[0]['rule_id']) && !empty($list[0]['rule_id'])) {
            $id = $list[0]['rule_id'];
        }
        return $id;
    }

    public function getStandardIds($param,$column) {
        $where = [];
        if (isset($param['project_id'])&&$param['project_id']) {
            $where[] = ['project_id', '=', $param['project_id']];
        }
        if (isset($param['rule_id'])&&$param['rule_id']) {
            $where[] = ['rule_id', '=', $param['rule_id']];
        }
        if (isset($param['village_id'])&&$param['village_id']) {
            $where[] = ['village_id', '=', $param['village_id']];
        }
        return $this->HouseNewChargeStandardBind->getColumn($where, $column);
    }


    public function addNewParkRule($param,$ruleInfo=[]){
        $data=[];
        if (empty($param['id'])){
            if ($param['fees_type']==3){
                $db_house_village_park_charge=new HouseVillageParkCharge();
                $db_house_village_park_config=new HouseVillageParkConfig();
                $charge_set=[];
                foreach ($param['charge_set'][0] as $k=>$v){
                    if (!is_numeric($v)||empty($v)){
                        throw new \think\Exception("请正确输入收费时长");
                    }
                    $charge_set[$k]['time']=(double)$v;
                }
                foreach ($param['charge_set'][1] as $k=>$v){
                    if (!is_numeric($v)||empty($v)){
                        throw new \think\Exception("请正确输入收费金额");
                    }
                    $charge_set[$k]['money']=(double)$v;
                }
                $charge_set1=[];
                foreach ($charge_set as $vv){
                    $charge_set1[]=$vv;
                }
                if (!is_numeric($param['charge_money'])) {
                    throw new \think\Exception("请正确输入步长对应的金额");
                }
                if (!empty($param['max_charge_money'])&&!is_numeric($param['max_charge_money'])) {
                    throw new \think\Exception("请正确输入封顶金额");
                }
                if (!empty($param['first_charge_money'])&&!is_numeric($param['first_charge_money'])) {
                    throw new \think\Exception("请正确输入首停金额");
                }
                if (isset($param['charge_money'])) {
                    $param['charge_money']=(double)$param['charge_money'];
                }
                if (isset($param['max_charge_money'])) {
                    $param['max_charge_money']=(double)$param['max_charge_money'];
                }
                if (isset($param['first_charge_money'])) {
                    $param['first_charge_money']=(double)$param['first_charge_money'];
                }
                if (empty($param['charge_type'])) {
                    throw new \think\Exception("收费类型不能为空");
                }
                if (empty($param['charge_set'])) {
                    throw new \think\Exception("费用设置不能为空");
                }
                if (empty($param['charge_time'])) {
                    throw new \think\Exception("计算步长不能为空");
                }
                if (empty($param['charge_money'])) {
                    throw new \think\Exception("步长对应的金额不能为空");
                }
                if ($param['charge_money']<0) {
                    throw new \think\Exception("请正确输入步长对应的金额");
                }
                if (!empty($param['max_charge_money'])&&$param['max_charge_money']<0){
                    throw new \think\Exception("请正确输入封顶金额");
                }
                if (!empty($param['first_free_time'])&&!empty($param['free_time'])&&$param['first_free_time']<=$param['free_time']){
                    throw new \think\Exception("首停时间需大于免费时长");
                }
                if (!empty($param['first_charge_money'])&&!empty($param['max_charge_money'])&&$param['first_charge_money']>$param['max_charge_money']){
                    throw new \think\Exception("首停金额不能大于封顶费用");
                }
                $village_park_config= $db_house_village_park_config->getFind(['village_id' =>$param['village_id']]);
                $park_data['charge_name'] = $param['charge_name'];
                $park_data['charge_type'] = $param['charge_type'];
                $park_data['charge_set'] = serialize($charge_set1);
                $park_data['free_time'] = $param['free_time']?$param['free_time']:0;
                $park_data['max_charge_money'] = $param['max_charge_money']?$param['max_charge_money']:0;
                $park_data['first_free_time'] = $param['first_free_time']?$param['first_free_time']:0;
                $park_data['first_charge_money'] = $param['first_charge_money']? $param['first_charge_money']:0;
                $park_data['village_id'] = $param['village_id'];
                $park_data['park_sys_type'] = $village_park_config['park_sys_type'];
                $park_data['status'] = 1;
                $park_data['charge_money'] = $param['charge_money'];
                $park_data['charge_time'] = $param['charge_time'];
                $park_data['updateTime'] = time();
                $park_data['addTime'] = time();
                $id=$db_house_village_park_charge->addFind($park_data);
                $data['unit_price'] = abs($param['unit_price']);
                $data['charge_price'] = abs($param['unit_price']);
                $data['rate'] = (intval($param['rate']) == 0) ? 1 : intval($param['rate']);
                $data['is_prepaid'] = 2;
                $data['park_charge_id'] = $id;
            }
            elseif ($param['fees_type']==4){
                if (!empty($param['give_cycle_type'])&&!empty($param['give_cycle_datetype'])) {
                    $data11 = array(
                        'type' => 2,
                        'cycle' => 1,
                        'village_id' => $param['village_id'],
                        'cycle_param' => 0,
                        'give_cycle_type' => $param['give_cycle_type'],
                        'give_cycle_datetype' => $param['give_cycle_datetype'],
                        'status' => 1,
                        'update_time' => time(),
                    );
                    $this->HouseNewChargePrepaid->addFind($data11);
                }
                $data['unit_price'] = abs($param['charge_price']);
                $data['charge_price'] = abs($param['charge_price']);
                $data['rate'] = (intval($param['rate']) == 0) ? 1 : intval($param['rate']);
                $data['is_prepaid'] = 1;
            }
        }else{
         //   print_r($param);exit;
            if ($param['fees_type']==3){
                if (empty($ruleInfo['park_charge_id'])){
                    throw new \think\Exception("停车收费标准不能为空");
                }
                $db_house_village_park_charge=new HouseVillageParkCharge();
                $db_house_village_park_config=new HouseVillageParkConfig();
                $charge_set=[];
                foreach ($param['charge_set'][0] as $k=>$v){
                    if (!is_numeric($v)||empty($v)){
                        throw new \think\Exception("请正确输入收费时长");
                    }
                    $charge_set[$k]['time']=$v;
                }
                foreach ($param['charge_set'][1] as $k=>$v){
                    if (!is_numeric($v)||empty($v)){
                        throw new \think\Exception("请正确输入收费金额");
                    }
                    $charge_set[$k]['money']=$v;
                }
                $charge_set1=[];
                foreach ($charge_set as $vv){
                    $charge_set1[]=$vv;
                }
                if (!is_numeric($param['charge_money'])) {
                    throw new \think\Exception("请正确输入步长对应的金额");
                }
                if (!empty($param['max_charge_money'])&&!is_numeric($param['max_charge_money'])) {
                    throw new \think\Exception("请正确输入封顶金额");
                }
                if (!empty($param['first_charge_money'])&&!is_numeric($param['first_charge_money'])) {
                    throw new \think\Exception("请正确输入首停金额");
                }
                if (isset($param['charge_money'])) {
                    $param['charge_money']=(double)$param['charge_money'];
                }
                if (isset($param['max_charge_money'])) {
                    $param['max_charge_money']=(double)$param['max_charge_money'];
                }
                if (isset($param['first_charge_money'])) {
                    $param['first_charge_money']=(double)$param['first_charge_money'];
                }
                if (empty($param['charge_type'])) {
                    throw new \think\Exception("收费类型不能为空");
                }
                if (empty($param['charge_set'])) {
                    throw new \think\Exception("费用设置不能为空");
                }
                if (empty($param['charge_time'])) {
                    throw new \think\Exception("计算步长不能为空");
                }
                if (empty($param['charge_money'])) {
                    throw new \think\Exception("步长对应的金额不能为空");
                }
                if (!empty($param['first_free_time'])&&!empty($param['free_time'])&&$param['first_free_time']<$param['free_time']){
                    throw new \think\Exception("首停时间需大于免费时长");
                }
                if (!empty($param['first_charge_money'])&&!empty($param['max_charge_money'])&&$param['first_charge_money']>$param['max_charge_money']){
                    throw new \think\Exception("首停金额不能大于封顶费用");
                }
                $park_charge_info=$db_house_village_park_charge->getFind(['id'=>$ruleInfo['park_charge_id']]);
                if (empty($park_charge_info)){
                    throw new \think\Exception("停车收费标准不能为空");
                }
                $village_park_config= $db_house_village_park_config->getFind(['village_id' =>$param['village_id']]);
                $park_data['charge_name'] = $param['charge_name'];
                $park_data['charge_type'] = $param['charge_type'];
                $park_data['charge_set'] = serialize($charge_set1);
                $park_data['free_time'] = $param['free_time']?$param['free_time']:0;
                $park_data['max_charge_money'] = $param['max_charge_money']?$param['max_charge_money']:0;
                $park_data['first_free_time'] = $param['first_free_time']?$param['first_free_time']:0;
                $park_data['first_charge_money'] = $param['first_charge_money']? $param['first_charge_money']:0;
                $park_data['village_id'] = $param['village_id'];
                $park_data['park_sys_type'] = $village_park_config['park_sys_type'];
                $park_data['status'] = 1;
                $park_data['charge_money'] = $param['charge_money'];
                $park_data['charge_time'] = $param['charge_time'];
                $park_data['updateTime'] = time();
                $park_data['addTime'] = time();
                $id=$db_house_village_park_charge->save_one(['id'=>$ruleInfo['park_charge_id']],$park_data);
                $data['charge_price'] = isset($param['unit_price'])?abs($param['unit_price']):0;
                $data['unit_price'] = isset($param['unit_price'])?abs($param['unit_price']):0;
                $data['is_prepaid'] = 2;
                $data['park_charge_id'] = $id;
            }
            elseif ($param['fees_type']==4){
                if (!empty($param['give_cycle_type'])&&!empty($param['give_cycle_datetype'])){
                    $prepaid_info=$this->HouseNewChargePrepaid->getFind(['charge_rule_id'=>$ruleInfo['id']]);
                    if (empty($prepaid_info)){
                        $data1=array(
                            'type'=>2,
                            'cycle'=>1,
                            'village_id' => $param['village_id'],
                            'cycle_param'=>0,
                            'give_cycle_type'=>$param['give_cycle_type'],
                            'give_cycle_datetype'=>$param['give_cycle_datetype'],
                            'status'=>1,
                            'update_time'=>time(),
                        );
                        $this->HouseNewChargePrepaid->addFind($data1);
                    }else{
                        $data1=array(
                            'type'=>2,
                            'cycle'=>1,
                            'cycle_param'=>0,
                            'give_cycle_type'=>$param['give_cycle_type'],
                            'give_cycle_datetype'=>$param['give_cycle_datetype'],
                            'status'=>1,
                            'update_time'=>time(),
                        );
                        $this->HouseNewChargePrepaid->editFind(['charge_rule_id'=>$ruleInfo['id']],$data1);
                    }
                }

                $data['unit_price'] = isset($param['charge_price'])?abs($param['charge_price']):0;
                $data['charge_price'] = isset($param['charge_price'])?abs($param['charge_price']):0;
                $data['is_prepaid'] = 1;
            }
        }
        $data['fees_type'] = $param['fees_type'];
        return $data;
    }

    /**
     * 批量绑定车位
     * @author:zhubaodi
     * @date_time: 2022/3/7 17:46
     */
    public function addBindAllPosition($data){
        $db_house_new_charge_standard_bind=new HouseNewChargeStandardBind();
        $db_house_village_parking_position=new HouseVillageParkingPosition();
        $db_rule = new HouseNewChargeRule();
        $ids=[];
        $ruleInfo = $db_rule->getOne(['id' => $data['rule_id']]);
        if (empty($ruleInfo)) {
            throw new \think\Exception("收费标准信息不存在，无法添加绑定");
        }
        if (!empty($data['garage_id'])){
            $where=[];
            $where['garage_id']=$data['garage_id'];
            $where['is_del']=1;
           $position_bind_ids=$db_house_new_charge_standard_bind->getColumn($where,'position_id');
           if (!empty($position_bind_ids)) {
               $where1 = [
                   ['garage_id', 'in', $data['garage_id']],
                   ['position_id', 'not in', $position_bind_ids],
               ];
           }else {
               $where1 = [
                   ['garage_id', 'in', $data['garage_id']],
               ];
           }
               $position_ids=$db_house_village_parking_position->getList($where1,'position_id,garage_id');

               if (!empty($position_ids)){
                   $position_ids=$position_ids->toArray();
                   if (!empty($position_ids)){
                       foreach ($position_ids as $v) {
                           $bind_data = [
                               'rule_id' => $data['rule_id'],
                               'project_id' => $ruleInfo['charge_project_id'],
                               'village_id' => $data['village_id'],
                               'garage_id' => $v['garage_id'],
                               'position_id' => $v['position_id'],
                               'bind_type' => 2,
                               'order_add_type' => $ruleInfo['bill_create_set'],
                               'charge_valid_time' => $ruleInfo['charge_valid_time'],
                               'add_time' => time(),
                               'update_time' => time(),
                               'is_del' => 1,
                           ];
                           $id = $db_house_new_charge_standard_bind->addOne($bind_data);
                           if ($id > 0) {
                               $ids[] = $id;
                           }
                       }
                   }
               }

        }
        if (empty($ids)){
            throw new \think\Exception("绑定失败");
        }
        return $ids;
    }

    /**
     * 查询临时车收费标准
     * @author:zhubaodi
     * @date_time: 2022/3/9 16:00
     */
    public function getTempRuleInfo($data){
        $rule_info=[];
        $db_house_village_park_charge=new HouseVillageParkCharge();
        $db_house_new_charge_prepaid=new HouseNewChargePrepaid();
        if ($data['fees_type']==4){
            $list=$db_house_new_charge_prepaid->getList(['charge_rule_id'=>$data['id']]);
            if (!empty($list)){
                $list=$list->toArray();
            }
            if (!empty($list)){
                $list=$list[0];
                unset($list['id']);
            }
            if (empty($list)){
                $list['give_cycle_type']=0;
                $list['give_cycle_datetype']=1;
            }
            return $list;
        }else{
            if (!empty($data['park_charge_id'])){
                $rule_info=$db_house_village_park_charge->getFind(['id'=>$data['park_charge_id']]);
                if (!empty($rule_info)){
                    $rule_info=$rule_info->toarray();
                    if (!empty($rule_info['charge_set'])){
                        $rule_info['charge_set']=unserialize($rule_info['charge_set']);
                    }
                }
            }
            return $rule_info;
        }

    }

    public function getMonthParkRuleList($data)
    {
        $db_house_new_charge_standard_bind = new HouseNewChargeStandardBind();
        $where = [];
        $where['c.charge_type'] = 'park_new';
        $where['p.village_id'] = $data['village_id'];
        $where['p.status'] = 1;
        $project_ids = $this->HouseNewChargeProject->getProjectColumn($where, 'p.id');
      //  print_r([$where,$project_ids]);exit;

        if (empty($project_ids)) {
            throw new \think\Exception("月租车收费项目不存在，请先添加月租车收费项目");
        }
        $where_bind = [];
        $where_bind['garage_id'] = $data['garage_id'];
        $where_bind['project_id'] = $project_ids;
        $where_bind['is_del'] = 1;
        $rule_ids = $db_house_new_charge_standard_bind->getColumn($where_bind, 'rule_id');
        if (empty($rule_ids)) {
            throw new \think\Exception("当前车库未绑定月租车收费规则，请先绑定月租车收费规则");
        }
        $where_rule = [];
        $where_rule['id'] = $rule_ids;
        $where_rule['fees_type'] = 4;
        $where_rule['status'] = 1;
        $order = 'id desc';
        $rule_list = $this->HouseNewChargeRule->getList($where_rule, "*", $order, $data['page'], $data['limit']);

        if (!empty($rule_list)) {
            $rule_list = $rule_list->toArray();
        }
        $data_list = [];
        if (!empty($rule_list)) {

            foreach ($rule_list as $k => $v) {
                $data_list[$k]['id'] = $v['id'];
                $data_list[$k]['charge_type'] = 'park_new';
                $data_list[$k]['subject_id'] = $v['subject_id'];
                $data_list[$k]['charge_project_id'] = $v['charge_project_id'];
                $data_list[$k]['charge_name'] = $v['charge_name'];
                $data_list[$k]['charge_txt'] = '月租车收费规则';
                if ($v['bill_create_set'] == 1) {
                    $data_list[$k]['bill_create_set_txt'] = '按日生成';
                } elseif ($v['bill_create_set'] == 2) {
                    $data_list[$k]['bill_create_set_txt'] = '按月生成';
                } else {
                    $data_list[$k]['bill_create_set_txt'] = '按年生成';
                }
                if (!empty($v['charge_valid_time'])) {
                    $data_list[$k]['charge_valid_time'] = date('Y-m-d', $v['charge_valid_time']);
                }
                if ($v['bill_type'] == 1) {
                    $data_list[$k]['bill_type_txt'] = '手动生成';
                } else {
                    $data_list[$k]['bill_type_txt'] = '自动生成';
                }
            }
        }
        $count = $this->HouseNewChargeRule->getCount($where_rule);
        $data1 = [];
        $data1['list'] = $data_list;
        $data1['total_limit'] = $data['limit'];
        $data1['count'] = $count;
        return $data1;
    }

    public function getChargeValidType($charge_rule_id){
        $type=3;
        $arr=[
            1=>'日',
            2=>'月',
            3=>'年',
        ];
        $rr= $this->HouseNewChargeRule->getOne(['id'=>$charge_rule_id],'bill_create_set');
        if($rr && !$rr->isEmpty()){
            $type= $rr['bill_create_set'];
        }
        return $arr[$type];

    }

}