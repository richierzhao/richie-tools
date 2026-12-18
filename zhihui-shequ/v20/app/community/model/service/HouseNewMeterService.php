<?php

namespace app\community\model\service;

use app\common\model\service\export\ExportService as BaseExportService;
use app\common\model\service\plan\PlanService;
use app\common\model\service\UploadFileService;
use app\common\model\service\weixin\TemplateNewsService;
use app\community\model\db\Area;
use app\community\model\db\AreaStreet;
use app\community\model\db\HouseMeterAdminElectric;
use app\community\model\db\HouseMeterElectricGroup;
use app\community\model\db\HouseNewChargeNumber;
use app\community\model\db\HouseNewChargeProject;
use app\community\model\db\HouseNewChargeRule;
use app\community\model\db\HouseNewChargeStandardBind;
use app\community\model\db\HouseNewMeterDirector;
use app\community\model\db\HouseVillage;
use app\community\model\db\HouseVillageFloor;
use app\community\model\db\HouseVillageLayer;
use app\community\model\db\HouseVillageMeterReading;
use app\community\model\db\HouseVillageSingle;
use app\community\model\db\HouseVillageUserVacancy;
use app\community\model\service\HouseVillageUserVacancyService;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class HouseNewMeterService
{
    /**
     * 抄表项目列表
     * @author lijie
     * @date_time 2021/07/09
     * @param array $where
     * @param bool $field
     * @param int $page
     * @param int $limit
     * @param string $order
     * @return mixed
     */
    public function getMeterProject($where=[],$field=true,$page=1,$limit=15,$order='p.id DESC')
    {
        $db_house_new_meter_project = new HouseNewChargeProject();
        $data = $db_house_new_meter_project->getList($where,$field,$order,$page,$limit);
        return $data;
    }

    /**
     * 最后一次抄表录入记录
     * @author lijie
     * @date_time 2021/09/07
     * @param array $where
     * @param bool $field
     * @param string $order
     * @return array|\think\Model|null
     */
    public function getMeterRecordInfo($where=[],$field=true,$order='id DESC')
    {
        $db_house_village_meter_reading = new HouseVillageMeterReading();
        $data = $db_house_village_meter_reading->getOne($where,$field,$order);
        return $data;
    }

    /**
     * 抄表项目列表数量
     * @author lijie
     * @date_time 2021/07/09
     * @param array $where
     * @return mixed
     */
    public function getMeterProjectCount($where=[])
    {
        $db_house_new_meter_project = new HouseNewChargeProject();
        $count = $db_house_new_meter_project->getCount($where);
        return $count;
    }

    public function getMeterProjectInfo($where=[],$field=true)
    {
        $db_house_new_meter_project = new HouseNewChargeProject();
        $count = $db_house_new_meter_project->getFind($where,$field);
        return $count;
    }

    /**
     * 负责人列表
     * @author lijie
     * @date_time 2021/07/09
     * @param array $where
     * @param bool $field
     * @param int $page
     * @param int $limit
     * @param string $order
     * @return \think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getMeterDirectorList($where=[],$field=true,$page=1,$limit=15,$order='id DESC')
    {
        $db_house_new_meter_director = new HouseNewMeterDirector();
        $data = $db_house_new_meter_director->getList($where,$field,$page,$limit,$order);
        if($data){
            foreach ($data as $k=>$v) {
                $data[$k]['add_time_txt'] = date('Y-m-d H:i:s',$v['add_time']);
                $notice_time = explode(',',$v['notice_time']);
                $data[$k]['notice_time_txt'] = "于{$notice_time[0]}日 {$notice_time[1]}发送提醒";
            }
        }
        return $data;
    }

    /**
     * 负责人数量
     * @author lijie
     * @date_time 2021/07/09
     * @param array $where
     * @return int
     */
    public function getMeterDirectorCount($where=[])
    {
        $db_house_new_meter_director = new HouseNewMeterDirector();
        $count = $db_house_new_meter_director->getCount($where);
        return $count;
    }

    /**
     * 添加负责人
     * @author lijie
     * @date_time 2021/07/09
     * @param array $data
     * @return int|string
     */
    public function addMeterDirector($data=[])
    {
        $db_house_new_meter_director = new HouseNewMeterDirector();
        $res = $db_house_new_meter_director->addOne($data);
        return $res;
    }

    /**
     * 修改负责人信息
     * @author lijie
     * @date_time 2021/07/09
     * @param array $where
     * @param array $data
     * @return int|string
     */
    public function saveMeterDirector($where=[],$data=[])
    {
        $db_house_new_meter_director = new HouseNewMeterDirector();
        $res = $db_house_new_meter_director->saveOne($where,$data);
        return $res;
    }

    /**
     * 负责人详情
     * @author lijie
     * @date_time 2021/07/10
     * @param array $where
     * @param bool $field
     * @return array|\think\Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getMeterDirectorInfo($where=[],$field=true)
    {
        $db_house_new_meter_director = new HouseNewMeterDirector();
        $data = $db_house_new_meter_director->getOne($where,$field);
        return $data;
    }

    /**
     * 添加抄表记录
     * @author lijie
     * @date_time 2021/07/10
     * @param $data
     * @return int|string
     */
    public function addMeterReading($data)
    {
        $db_house_village_meter_reading = new HouseVillageMeterReading();
        $id = $db_house_village_meter_reading->addOne($data);
        return $id;
    }

    /**
     * 获取绑定信息
     * @author lijie
     * @date_time 2022/02/17
     * @param array $where
     * @return mixed
     */
    public function getIsBind($where=[])
    {
        $db_house_new_charge_standard_bind = new HouseNewChargeStandardBind();
        $data = $db_house_new_charge_standard_bind->getOne($where);
        if($data){
            $data = $data->toArray();
        }
        return $data;
    }

    public function getMeterReadingRecordList($where=[],$field=true,$page=1,$limit=15,$order='id DESC')
    {
        $db_house_village_meter_reading = new HouseVillageMeterReading();
        $data = $db_house_village_meter_reading->getLists($where,$field,$page,$limit,$order);
        return $data;
    }

    /**
     * 抄表记录
     * @author lijie
     * @date_time 2021/07/10
     * @param array $where
     * @param bool $field
     * @param int $page
     * @param int $limit
     * @param string $order
     * @return \think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getMeterReadingRecord($where=[],$field=true,$page=1,$limit=15,$order='id DESC')
    {
        $db_house_village_meter_reading = new HouseVillageMeterReading();
        $service_house_village_single = new HouseVillageSingleService();
        $data = $db_house_village_meter_reading->getList($where,$field,$page,$limit,$order);
        if($data){
            $service_house_village_user_vacancy = new HouseVillageUserVacancyService();
            $service_house_village = new HouseVillageService();
            foreach ($data as $k=>$v){
                $data[$k]['realname'] = $v['work_name'];
                $data[$k]['add_time_txt'] = date('Y-m-d H:i:s',$v['add_time']);
                $room_info = $service_house_village_user_vacancy->getUserVacancyInfo(['pigcms_id'=>$v['layer_num']],'name,phone,single_id,floor_id,layer_id,pigcms_id,village_id,room');
                $address = $service_house_village->getSingleFloorRoom($room_info['single_id'],$room_info['floor_id'],$room_info['layer_id'],$room_info['pigcms_id'],$room_info['village_id']);
                $data[$k]['name'] = $room_info['name']?$room_info['name']:$v['user_name'];
                $data[$k]['phone'] = $room_info['phone']?$room_info['phone']:$v['user_bind_phone'];
                $data[$k]['address'] = $address;
                $single_info = $service_house_village_single->getSingleInfo(['id'=>$room_info['single_id']],'single_name');
                $floor_info = $service_house_village->getHouseVillageFloorWhere(['floor_id'=>$room_info['floor_id']],'floor_name');
                $layer_info = $service_house_village->getHouseVillageLayerWhere(['id'=>$room_info['layer_id']],'layer_name');
                $data[$k]['single_name'] = isset($single_info['single_name'])?$single_info['single_name']:'';
                $data[$k]['floor_name'] = isset($floor_info['floor_name'])?$floor_info['floor_name']:'';
                $data[$k]['layer_name'] = isset($layer_info['layer_name'])?$layer_info['layer_name']:'';
                $data[$k]['room'] = isset($room_info['room'])?$room_info['room']:'';
            }
        }
        return $data;
    }

    /**
     * 抄表记录数量
     * @author lijie
     * @date_time 2021/07/12
     * @param array $where
     * @return int
     */
    public function getMeterReadingRecordCount($where=[])
    {
        $db_house_village_meter_reading = new HouseVillageMeterReading();
        $count = $db_house_village_meter_reading->getMeterCount($where);
        return $count;
    }

    /**
     * 给负责人发送抄表模板消息
     * @author lijie
     * @date_time 2021/07/12
     * @param array $param
     * @return bool
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function sendMeterMessage($param=[])
    {
        if(empty($param)){
            return false;
        }
        $director_id = $param['director_id'];
        $db_house_new_meter_director = new HouseNewMeterDirector();
        $director_info = $db_house_new_meter_director->getOne(['id'=>$director_id],true);
        if(empty($director_info)){
            return false;
        }
        $notice_time = explode(',',$director_info['notice_time']);
        //发送模板消息
        $service_house_worker = new HouseWorkerService();
        $templateNewsService = new TemplateNewsService();
        $worker_info = $service_house_worker->getOneWorker(['wid'=>$director_info['worker_id']],'openid');
        $href = '';
        $datamsg = array(
            'tempKey' => 'OPENTM405462911',
            'dataArr' => array(
                'href' => $href,
                'wecha_id' => $worker_info['openid'],
                'first' => '您有一项工作需处理',
                'keyword1' => '工作',
                'keyword2' =>'已发送',
                'keyword3' => date('H时i分',$_SERVER['REQUEST_TIME']),
                'keyword4' => '',
                'remark' => '\n请点击查看详细信息！'
            )
        );
        $templateNewsService->sendTempMsg($datamsg['tempKey'], $datamsg['dataArr']);
        //添加子计划任务
        /*
        $service_plan = new PlanService();
        $time = strtotime(date('Y-m',strtotime('+1 month')).'-'.$notice_time[0].' '.$notice_time[1]);
        $param['plan_time'] = $time;
        $param['space_time'] = 0;
        $param['add_time'] = time();
        $param['file'] = 'sub_village_send_meter_message';
        $param['time_type'] = 1;
        $param['unique_id'] = 'worker_meter_message_'.$director_id;
        $param['param'] = serialize(['director_id'=>$director_id]);
        $service_plan->addTask($param,1);
        */
        return true;
    }

    /*public function saveExcel($data=[])
    {
        $service_house_new_cashier = new HouseNewCashierService();
        $title = ['地址', '业主名', '电话', '单价（元）', '倍率', '抄表时间', '起度', '止度', '操作人', '备注'];
        $res = $service_house_new_cashier->saveExcel($title, $data, '已缴账单明细表' . time());
        return $res;
    }*/

    /**
     * 导出抄表记录
     * @author lijie
     * @date_time 2021/07/15
     * @param array $data
     * @param string $title
     * @param string $file_name
     * @throws \think\Exception
     */
    public function saveExcel($data=[],$title='',$file_name='')
    {
        $spreadsheet = new Spreadsheet();
        $worksheet = $spreadsheet->getActiveSheet();
        //设置单元格内容
        $worksheet->setCellValueByColumnAndRow(1, 1, '楼栋');
        $worksheet->setCellValueByColumnAndRow(2, 1, '单元');
        $worksheet->setCellValueByColumnAndRow(3, 1, '楼层');
        $worksheet->setCellValueByColumnAndRow(4, 1, '房间号');
        $worksheet->setCellValueByColumnAndRow(5, 1, '业主名');
        $worksheet->setCellValueByColumnAndRow(6, 1, '电话');
        $worksheet->setCellValueByColumnAndRow(7, 1, '单价（元）');
        $worksheet->setCellValueByColumnAndRow(8, 1, '倍率');
        $worksheet->setCellValueByColumnAndRow(9, 1, '抄表时间');
        $worksheet->setCellValueByColumnAndRow(10, 1, '起度');
        $worksheet->setCellValueByColumnAndRow(11, 1, '止度');
        $worksheet->setCellValueByColumnAndRow(12, 1, '操作人');
        $worksheet->setCellValueByColumnAndRow(13, 1, '备注');
        //设置单元格样式
        $worksheet->getStyle('A1:O1')->getFont()->setName('黑体')->setSize(12);
        $spreadsheet->getActiveSheet()->getColumnDimension('A')->setWidth(40);
        $spreadsheet->getActiveSheet()->getColumnDimension('B')->setWidth(20);
        $spreadsheet->getActiveSheet()->getColumnDimension('C')->setWidth(20);
        $spreadsheet->getActiveSheet()->getColumnDimension('D')->setWidth(20);
        $spreadsheet->getActiveSheet()->getColumnDimension('E')->setWidth(15);
        $spreadsheet->getActiveSheet()->getColumnDimension('F')->setWidth(30);
        $spreadsheet->getActiveSheet()->getColumnDimension('G')->setWidth(15);
        $spreadsheet->getActiveSheet()->getColumnDimension('H')->setWidth(15);
        $spreadsheet->getActiveSheet()->getColumnDimension('I')->setWidth(20);
        $spreadsheet->getActiveSheet()->getColumnDimension('J')->setWidth(20);
        $spreadsheet->getActiveSheet()->getColumnDimension('K')->setWidth(15);
        $spreadsheet->getActiveSheet()->getColumnDimension('L')->setWidth(20);
        $spreadsheet->getActiveSheet()->getColumnDimension('M')->setWidth(20);
        $len = count($data)-1;
        $row = 0;
        $i = 0;
        $j=0;
        foreach ($data as $key => $val) {
            if ($i < $len+1) {
                $j = $i + 2; //从表格第2行开始
                $worksheet->setCellValueByColumnAndRow(1, $j, $data[$key]['single_name']);
                $worksheet->setCellValueByColumnAndRow(2, $j, $data[$key]['floor_name']);
                $worksheet->setCellValueByColumnAndRow(3, $j, $data[$key]['layer_name']);
                $worksheet->setCellValueByColumnAndRow(4, $j, $data[$key]['room']);
                $worksheet->setCellValueByColumnAndRow(5, $j, $data[$key]['name']);
                $worksheet->setCellValueByColumnAndRow(6, $j, $data[$key]['phone']);
                $worksheet->setCellValueByColumnAndRow(7, $j,  '¥' . $data[$key]['unit_price']);
                $worksheet->setCellValueByColumnAndRow(8, $j, $data[$key]['rate']);
                $worksheet->setCellValueByColumnAndRow(9, $j, $data[$key]['add_time_txt']);
                $worksheet->setCellValueByColumnAndRow(10, $j, $data[$key]['start_ammeter']);
                $worksheet->setCellValueByColumnAndRow(11, $j,$data[$key]['last_ammeter']);
                $worksheet->setCellValueByColumnAndRow(12, $j, $data[$key]['realname']);
                $worksheet->setCellValueByColumnAndRow(13, $j, $data[$key]['note']);
                $i++;
            }
            $row++;
        }
        $styleArrayBody = [
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            ],
        ];
        $total_rows = $row + 1;
        //添加所有边框/居中
        $worksheet->getStyle('A1:O' . $total_rows)->applyFromArray($styleArrayBody);
        //下载
        (new BaseExportService())->phpSpreadsheet($file_name, $spreadsheet);
        return $this->downloadExportFile($file_name);
    }

    /**
     * 下载表格
     */
    public function downloadExportFile($param)
    {
        $returnArr = [];
        if (!file_exists(request()->server('DOCUMENT_ROOT') . '/v20/runtime/' . $param)) {
            $returnArr['error'] = 1;
            return $returnArr;
        }
        $filename = $param;
        $ua = request()->server('HTTP_USER_AGENT');
        $ua = strtolower($ua);
        if (preg_match('/msie/', $ua) || preg_match('/edge/', $ua) || preg_match('/trident/', $ua)) { //判断是否为IE或Edge浏览器
            $filename = str_replace('+', '%20', urlencode($filename)); //使用urlencode对文件名进行重新编码
        }

        $returnArr['url'] = cfg('site_url') . '/v20/runtime/' . $param;
        $returnArr['error'] = 0;

        return $returnArr;
    }

    /**
     * 导入抄表
     * @author lijie
     * @date_time 2021/10/22
     * @param $file
     * @param $charge_name
     * @param $village_id
     * @param $uid
     * @return array|string
     * @throws \think\Exception
     */
    public function upload($file,$village_id,$uid,$charge_name)
    {
        $savepath = $file;
        $filed = [
            'A' => 'single_name',
            'B' => 'floor_name',
            'C' => 'layer_name',
            'D' => 'room',
            'E' => 'unit_price',
            'F' => 'start_ammeter',
            'G' => 'last_ammeter',
            'H' => 'note',
        ];
        $data = $this->readFile($_SERVER['DOCUMENT_ROOT'] . $savepath, $filed, 'Xls');
        $data = array_values($data);
        $house_village = new HouseVillage();
        $village_single = new HouseVillageSingle();
        $village_floor = new HouseVillageFloor();
        $village_layer = new HouseVillageLayer();
        $vacancy = new HouseVillageUserVacancy();
        $res = '';
        if (!empty($data)) {
            $data_print = [];
            foreach ($data as $value) {
                if (empty($value['single_name']) || empty($value['floor_name']) || empty($value['layer_name']) || empty($value['room']) || empty($value['last_ammeter'])) {
                    continue;
                }
                if($value['start_ammeter']){
                    if($value['last_ammeter'] <= $value['start_ammeter']){
                        $value['failReason'] = '止度需要大于起度';
                        $data_print[] = $value;
                        continue;
                    }
                }
                $village_info = $house_village->getInfo(['village_id'=>$village_id]);
                if (empty($village_info)) {
                    $value['failReason'] = '所属小区不存在，请正确填写参数';
                    $data_print[] = $value;
                    continue;
                }
                $single_info = $village_single->getOne(['single_name' => $value['single_name'], 'status' => 1, 'village_id' => $village_id]);
                if (empty($single_info)) {
                    $value['failReason'] = '所属楼栋不存在，请正确填写参数';
                    $data_print[] = $value;
                    continue;
                }
                $floor_info = $village_floor->getOne(['floor_name' => $value['floor_name'], 'status' => 1, 'single_id' => $single_info['id']]);
                if (empty($floor_info)) {
                    $value['failReason'] = '所属单元不存在，请正确填写参数';
                    $data_print[] = $value;
                    continue;
                }
                $layer_info = $village_layer->getOne(['layer_name' => $value['layer_name'], 'status' => 1, 'floor_id' => $floor_info['floor_id']]);
                if (empty($layer_info)) {
                    $value['failReason'] = '所属楼层不存在，请正确填写参数';
                    $data_print[] = $value;
                    continue;
                }
                $vacancy_info = $vacancy->getOne(['room' => $value['room'], 'status' => [1, 2, 3], 'layer_id' => $layer_info['id']]);
                if (empty($vacancy_info)) {
                    $value['failReason'] = '所属房间号不存在，请正确填写参数';
                    $data_print[] = $value;
                    continue;
                }
                $db_house_new_charge_project = new HouseNewChargeProject();
                $service_house_new_charge_rule = new HouseNewChargeRuleService();
                $db_house_new_charge_number = new HouseNewChargeNumber();
                $db_house_new_charge_rule = new HouseNewChargeRule();
                $project_info = $db_house_new_charge_project->getOne(['name'=>$charge_name,'village_id'=>$village_id,'status'=>1],'id,subject_id');
                if(empty($project_info)){
                    $value['failReason'] = '收费项目不存在';
                    $data_print[] = $value;
                    continue;
                }
//                $rule_id = $service_house_new_charge_rule->getValidChargeRule($project_info['id']);
                $rule_id = $service_house_new_charge_rule->getStandardBind($project_info['id'],$vacancy_info['pigcms_id']);
                if(!$rule_id){
//                    $value['failReason'] = '收费项目未绑定收费标准';
                    $value['failReason'] = '收费项目未绑定费用对象';
                    $data_print[] = $value;
                    continue;
                }
                $number_info = $db_house_new_charge_number->get_one(['id'=>$project_info['subject_id']],'charge_type');
                if(empty($number_info)){
                    $value['failReason'] = '收费项目对应的收费科目不存在';
                    $data_print[] = $value;
                    continue;
                }
                $rule_info = $db_house_new_charge_rule->getOne(['id'=>$rule_id],'unit_price,rate');
                if(empty($rule_info)){
                    $value['failReason'] = '收费标准不存在';
                    $data_print[] = $value;
                    continue;
                }
                if($value['start_ammeter']){
                    $start_ammeter = $value['start_ammeter'];
                }else{
                    $record_info = $this->getMeterRecordInfo(['project_id'=>$project_info['id'],'layer_num'=>$vacancy_info['pigcms_id']],'last_ammeter','id DESC');
                    if($record_info){
                        $start_ammeter = $record_info['last_ammeter'];
                    }else{
                        $start_ammeter = 0;
                    }
                }
                if($value['unit_price'])
                    $unit_price = $value['unit_price'];
                else
                    $unit_price = $rule_info['unit_price'];
                $res = $this->meterReadingAdd($uid,$village_id,$single_info['id'],$floor_info['floor_id'],$layer_info['id'],$vacancy_info['pigcms_id'],$start_ammeter,$value['last_ammeter'],$charge_name,$unit_price,$number_info['charge_type'],$rule_id,$project_info['id'],$rule_info['rate'],$value['note']);
                if(!$res){
                    $value['failReason'] = '导入失败';
                    $data_print[] = $value;
                    continue;
                }
            }
            if (!empty($data_print)) {
                $title = ['楼号', '单元名称', '层号', '房间号',  '单价', '起度', '止度', '备注', '失败原因'];
                $res = $this->exportExcel($title, $data_print, '批量导入抄表列表' . time());
                return ['error'=>false,'msg'=>'导入失败','data'=>$res['url']];
            }

        }
         return ['error'=>true,'msg'=>'导入成功','data'=>[]];;

    }

    /**
     * 读取文件
     * @author:zhubaodi
     * @date_time: 2021/5/21 13:21
     */
    public function readFile($file, $filed, $readerType)
    {
        $uploadfile = $file;
        $reader = IOFactory::createReader($readerType); //设置以Excel5格式(Excel97-2003工作簿)
        $PHPExcel = $reader->load($uploadfile); // 载入excel文件
        $sheet = $PHPExcel->getSheet(0); // 读取第一個工作表
        $highestRow = $sheet->getHighestDataRow(); // 取得总行数
        $highestColumm = $sheet->getHighestColumn(); // 取得总列数
        $data = [];
        for ($row = 2; $row <= $highestRow; $row++) //行号从1开始
        {
            for ($column = 'A'; $column <= $highestColumm; $column++) //列数是以A列开始
            {
                $data[$row][$filed[$column]] = $sheet->getCell($column . $row)->getValue();
            }
        }
        return $data;
    }

    /**
     * 抄表
     * @author lijie
     * @date_time 2021/10/22
     * @param int $uid
     * @param int $village_id
     * @param int $single_id
     * @param int $floor_id
     * @param int $layer_id
     * @param int $vacancy_id
     * @param int $start_ammeter
     * @param int $last_ammeter
     * @param string $charge_name
     * @param int $unit_price
     * @param string $charge_type
     * @param int $rule_id
     * @param int $project_id
     * @param int $rate
     * @param string $note
     * @return bool
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function meterReadingAdd($uid=0,$village_id=0,$single_id=0,$floor_id=0,$layer_id=0,$vacancy_id=0,$start_ammeter=0,$last_ammeter=0,$charge_name='',$unit_price=0,$charge_type='',$rule_id=0,$project_id=0,$rate=1,$note='')
    {
        if(!$single_id || !$floor_id || !$layer_id || !$vacancy_id || !$last_ammeter || !$rate || empty($charge_name) || empty($charge_type)){
            return false;
        }
        if($last_ammeter < 0 || $start_ammeter < 0){
            return false;
        }
        $service_house_new_charge_rule = new HouseNewChargeRuleService();
        $info = $service_house_new_charge_rule->getCallInfo(['r.id'=>$rule_id],'n.charge_type,r.*,p.type');
        /*
        $condition1 = [];
        $condition1[] = ['vacancy_id','=',$vacancy_id];
        $condition1[] = ['status','=',1];
        $condition1[] = ['type','in',[0,3,1,2]];
        $service_house_village_user_bind = new HouseVillageUserBindService();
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
                $custom_number = $custom_value;
            }else{
                $custom_value = 1;
            }
        }else{
            $custom_value = 1;
        }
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
        $service_house_new_meter = new HouseNewMeterService();
        $service_house_village_user_bind = new HouseVillageUserBindService();
        $service_house_village = new HouseVillageService();
        $service_house_new_cashier = new HouseNewCashierService();
        try{
            $id = $service_house_new_meter->addMeterReading($insertData);
            if($id){
                $user_info = $service_house_village_user_bind->getBindInfo([['vacancy_id','=',$vacancy_id],['status','=',1],['type','in',[0,4]]],'uid,name,phone,pigcms_id,village_id');
                if($user_info){
                    $orderData['uid'] = $user_info['uid'];
                    $orderData['name'] = $user_info['name'];
                    $orderData['phone'] = $user_info['phone'];
                    $orderData['pigcms_id'] = $user_info['pigcms_id'];
                }
                $village_info = $service_house_village->getHouseVillageInfo(['village_id'=>$village_id],'property_id');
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
                if($res)
                    return true;
                return false;
            }else{
                return false;
            }
        }catch (\Exception $e){
            return false;
        }
    }

    /**
     * 导出文件
     * @author:zhubaodi
     * @date_time: 2021/5/21 14:44
     */
    public function exportExcel($title, $data, $fileName)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getDefaultColumnDimension()->setWidth(20);
        //  $sheet->getStyle('A')->getNumberFormat()->setFormatCode('@');
        //设置单元格内容
        $titCol = 'A';
        foreach ($title as $key => $value) {
            //单元格内容写入
            $sheet->setCellValue($titCol . '1', $value);
            $titCol++;
        }
        $row = 2;
        foreach ($data as $item) {
            $dataCol = 'A';
            foreach ($item as $value) {
                //单元格内容写入
                $sheet->setCellValue($dataCol . $row, $value);
                $dataCol++;
            }
            $row++;
        }
        //保存

        $styleArrayBody = [
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            ],
        ];
        $total_rows = $row + 1;
        //添加所有边框/居中
        $sheet->getStyle('A1:O' . $total_rows)->applyFromArray($styleArrayBody);
        //下载
        $filename = $fileName . '.xlsx';
        (new BaseExportService())->phpSpreadsheet($filename, $spreadsheet);
        return $this->downloadExportFile($filename);
    }

}