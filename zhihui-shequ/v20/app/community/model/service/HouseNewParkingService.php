<?php
/**
 * Created by PhpStorm.
 * Author: zhubaodi
 * Date Time: 2022/3/8 17:32
 */
namespace app\community\model\service;


use app\common\model\service\export\ExportService as BaseExportService;
use app\common\model\service\UploadFileService;
use app\community\model\db\Area;
use app\community\model\db\AreaStreet;
use app\community\model\db\BrandCars;
use app\community\model\db\HouseAdmin;
use app\community\model\db\HouseMeterAdminElectric;
use app\community\model\db\HouseMeterElectricGroup;
use app\community\model\db\HouseNewChargeProject;
use app\community\model\db\HouseNewChargeStandardBind;
use app\community\model\db\HouseNewOfflinePay;
use app\community\model\db\HouseNewPayOrder;
use app\community\model\db\HouseNewPayOrderSummary;
use app\community\model\db\HousePropertyDigit;
use app\community\model\db\HouseVillage;
use app\community\model\db\HouseVillageBindCar;
use app\community\model\db\HouseVillageCarAccessRecord;
use app\community\model\db\HouseVillageDetailRecord;
use app\community\model\db\HouseVillageFloor;
use app\community\model\db\HouseVillageLabel;
use app\community\model\db\HouseVillageLabelCat;
use app\community\model\db\HouseVillageLayer;
use app\community\model\db\HouseVillagePark;
use app\community\model\db\HouseVillageParkBlack;
use app\community\model\db\HouseVillageParkCharge;
use app\community\model\db\HouseVillageParkConfig;
use app\community\model\db\HouseVillageParkCoupon;
use app\community\model\db\HouseVillageParkFree;

use app\community\model\db\HouseNewChargeRule;

use app\community\model\db\HouseVillageParkingCar;
use app\community\model\db\HouseVillageParkingGarage;
use app\community\model\db\HouseVillageParkingPosition;
use app\community\model\db\HouseVillageBindPosition;

use app\community\model\db\HouseVillageParkingTemp;
use app\community\model\db\HouseVillagePayOrder;
use app\community\model\db\HouseVillagePrintTemplateNumber;
use app\community\model\db\HouseVillagePublicArea;
use app\community\model\db\HouseVillageSingle;
use app\community\model\db\HouseVillageUserBind;
use app\community\model\db\HouseVillageUserVacancy;
use app\community\model\db\HouseVillageVisitor;
use app\community\model\db\InPark;
use app\community\model\db\InParkElectriccar;
use app\community\model\db\NolicenceInPark;
use app\community\model\db\OutPark;
use app\community\model\db\ParkCoupons;
use app\community\model\db\ParkCouponsShop;
use app\community\model\db\ParkOpenLog;
use app\community\model\db\ParkPassage;
use app\community\model\db\ParkPlateresultLog;
use app\community\model\db\ParkShopCoupons;
use app\community\model\db\ParkSystem;
use app\community\model\db\ParkWhiteRecord;
use app\community\model\db\User;
use app\community\model\service\Park\D5Service;
use app\foodshop\model\service\message\SmsSendService;
use app\merchant\model\db\MerchantStore;
use error_msg\GetErrorMsg;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use think\Exception;

require_once '../extend/phpqrcode/phpqrcode.php';

class HouseNewParkingService
{
    public $park_sys_type = [
        0 => array(
            'park_sys_type' => 'A1',
            'name' => 'A1智慧停车',
            'park_sys_type_box' => 0
        ),
        1 => array(
            'park_sys_type' => 'D1',
            'name' => 'D1智慧停车',
            'park_sys_type_box' => 1
        ),
        3 => array(
            'park_sys_type' => 'D3',
            'name' => 'D3智慧停车',
            'park_sys_type_box' => 0
        ),
        4 => array(
            'park_sys_type' => 'D5',
            'name' => 'D5智慧停车',
            'park_sys_type_box' => 0
        ),
    ];
    public $relationship = ['1' => '车主', '2' => '父母', '3' => '配偶', '4' => '子女', '5' => '亲戚', '6' => '朋友', '7' => '其他'];
    public $label_function = [
        ['key'=>'power', 'value'=>'权限管理'],
        ['key'=>'outPark','value'=> '不在场车辆记录'],
        ['key'=>'passage','value'=> '车道管理'],
    ];
    public $park_type = array('1' => '军车', '2' => '警车', '3' => '消防车');
    public $car_color = array(
        array(
            'id' => 'A',
            'lable' => '白色'
        ),
        array(
            'id' => 'B',
            'lable' => '灰色'
        ),
        array(
            'id' => 'C',
            'lable' => '黄色'
        ),
        array(
            'id' => 'D',
            'lable' => '粉色'
        ),
        array(
            'id' => 'E',
            'lable' => '红色'
        ),
        array(
            'id' => 'F',
            'lable' => '紫色'
        ),
        array(
            'id' => 'G',
            'lable' => '绿色'
        ),
        array(
            'id' => 'H',
            'lable' => '蓝色'
        ),
        array(
            'id' => 'I',
            'lable' => '棕色'
        ),
        array(
            'id' => 'J',
            'lable' => '黑色'
        ),
        array(
            'id' => 'Z',
            'lable' => '其他'
        ),

    );
    /**
     * 月租车A、B、C、D
     * 临时车A、B、C、D、E、F、G、H
     * 储值车A、B、C、D
     * 免费车A、B
     * 不可改动，只可以后续添加
     * @var array
     */
    public $parking_car_type_arr  = [
        1 => '月租车A',
        2 => '月租车B',
        3 => '月租车C',
        4 => '月租车D',
        5 => '临时车A',
        6 => '临时车B',
        7 => '临时车C',
        8 => '临时车D',
        9 => '临时车E',
        10 => '临时车F',
        11 => '临时车G',
        12 => '临时车H',
        13 => '储值车A',
        14 => '储值车B',
        15 => '储值车C',
        16 => '储值车D',
        17 => '免费车A',
        18 => '免费车B',
    ];
    public $parking_car_type_value  = [
        '月租车A'=>1,
        '月租车B'=>2,
        '月租车C'=>3,
        '月租车D'=>4,
        '临时车A'=>5,
        '临时车B'=>6,
        '临时车C'=>7,
        '临时车D'=>8,
        '临时车E'=>9,
        '临时车F'=>10,
        '临时车G'=>11,
        '临时车H'=>12,
        '储值车A'=>13,
        '储值车B'=>14,
        '储值车C'=>15,
        '储值车D'=>16,
        '免费车A'=>17,
        '免费车B'=>18,
    ];
    public $parking_d1_car_type_arr  = [
        1 => '月租车A',
        2 => '月租车B',
        3 => '月租车C',
        4 => '月租车D',
    ];
    public $parking_d3_car_type_arr  = [
        1 => '月租车',
        2 => '临时车',
    ];

    public function __construct()
    {

    }

    public function getParkConfig(){
        return $this->park_sys_type;
    }

    public function getLabelFunction(){
        return $this->label_function;
    }

    /**
     * 新版添加车库
     * @author:zhubaodi
     * @date_time: 2022/3/8 17:34
     */
    public function addParkingGarage($data){
        $db_house_village_parking_garage=new HouseVillageParkingGarage();
        $db_house_village_parking_position=new HouseVillageParkingPosition();
        if ($data['position_count']<$data['position_month_count']){
            throw new \think\Exception("车位总数不能小于月租车位总数");
        }
        $garage_data=[];
        $garage_data['garage_num']=$data['garage_num'];
        $garage_data['garage_position']=$data['garage_position'];
        $garage_data['garage_remark']=$data['garage_remark'];
        $garage_data['village_id']=$data['village_id'];
        $garage_data['position_count']=$data['position_count'];
        $garage_data['position_month_count']=$data['position_month_count'];
        $garage_data['position_temp_count']=$data['position_count']-$data['position_month_count'];
        $garage_data['garage_addtime']=time();
        $insert_id=$db_house_village_parking_garage->addOne($garage_data);
        if ($insert_id>0){
            if ($data['add_position_type']==1){
                $position_num=explode('-',$data['rule_last'][0]);
                if ($position_num[1]>$data['position_count']){
                    for ($i=$position_num[0];$i<=$data['position_count'];$i++){
                        $position_data=[];
                        $position_data['garage_id']=$insert_id;
                        $position_data['position_num']=$data['rule_first'][0].$i;
                        $position_data['village_id']=$data['village_id'];
                        $db_house_village_parking_position->addOne($position_data);
                    }
                }else{
                    $position_num1=$data['position_count'];
                    foreach ($data['rule_first'] as $k=>$vv){
                        $position_num=explode('-',$data['rule_last'][$k]);
                        for ($i=$position_num[0];$i<=$position_num1;$i++){
                            $position_data=[];
                            $position_data['garage_id']=$insert_id;
                            $position_data['position_num']=$vv.$i;
                            $position_data['village_id']=$data['village_id'];
                            $db_house_village_parking_position->addOne($position_data);
                        }
                        if ($position_num1>$position_num[1]){
                            $position_num1=$position_num1-$position_num[1];
                        }else{
                            break;
                        }
                    }
                }
            }

        }

        return $insert_id;
    }


    /**
     * 新版编辑车库
     * @author:zhubaodi
     * @date_time: 2022/3/8 17:34
     */
    public function editParkingGarage($data){
        $db_house_village_parking_garage=new HouseVillageParkingGarage();
        $db_house_village_parking_position=new HouseVillageParkingPosition();
        if ($data['position_count']<$data['position_month_count']){
            throw new \think\Exception("车位总数不能小于月租车位总数");
        }
        $garage_info=$db_house_village_parking_garage->getOne(['garage_id'=>$data['garage_id']]);
        if (!empty($garage_info)){
            if ($garage_info['position_count']>$data['position_count']){
                throw new \think\Exception("车位总数不能小于当前车位总数");
            }
        }
        $garage_data=[];
        $garage_data['garage_num']=$data['garage_num'];
        $garage_data['garage_position']=$data['garage_position'];
        $garage_data['garage_remark']=$data['garage_remark'];
        $garage_data['village_id']=$data['village_id'];
        $garage_data['position_count']=$data['position_count'];
        $garage_data['position_month_count']=$data['position_month_count'];
        $garage_data['position_temp_count']=$data['position_count']-$data['position_month_count'];
        $garage_data['garage_addtime']=time();
        $insert_id=$db_house_village_parking_garage->saveOne(['garage_id'=>$data['garage_id']],$garage_data);
        return $insert_id;
    }


    /**
     * 新版编辑车库
     * @author:zhubaodi
     * @date_time: 2022/3/8 17:34
     */
    public function delParkingGarage($data){
        $db_house_village_parking_garage=new HouseVillageParkingGarage();
        $db_house_village_parking_position=new HouseVillageParkingPosition();
        $position_info=$db_house_village_parking_position->getFind(['garage_id'=>$data['garage_id'],'position_pattern'=>1]);
        if (!empty($position_info['position_id'])){
            throw new \think\Exception("请先删除当前车库对应的车位后，再删除车库");
        }
        $insert_id=$db_house_village_parking_garage->saveOne(['garage_id'=>$data['garage_id']],['status'=>0]);
        return $insert_id;
    }

    public function addParkConfig($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $park_data['park_versions']=$data['park_versions'];
        $park_data['park_show']=$data['park_show'];
        $park_data['is_park_month_type']=$data['is_park_month_type'];
        $park_data['is_temporary_park_type']=$data['is_temporary_park_type'];
        $park_data['visitor_money']=$data['visitor_money'];
        $park_data['park_sys_type']=$data['park_sys_type'];
        $park_data['village_id']=$data['village_id'];
        $park_data['free_park_time']=$data['free_park_time'];
        $park_data['park_position_type']=$data['park_position_type'];
        $park_data['in_park_type']=$data['in_park_type'];
        $park_data['temp_in_park_type']=$data['temp_in_park_type'];
        $park_data['free_open_gate']=$data['free_open_gate'];
        $park_data['not_inPark_money']=$data['not_inPark_money'];

        if ($data['park_sys_type'] == "D3") {
            $park_data['register_day'] = $data['register_day'];//备注
            $park_data['register_type'] = $data['register_type'];//备注
            $park_data['out_park_time'] =(int)$data['out_park_time'];
        }elseif ($data['park_sys_type'] == 'D5'){
            $park_data['d5_url'] = $data['d5_url'];
            $park_data['d5_name'] = $data['d5_name'];
            $park_data['d5_pass'] = $data['d5_pass'];
        }else {
            $park_data['comid'] =$data['comid'];
        }
        $park_data['union_id'] = $data['union_id'];
        $park_data['ckey'] = $data['ckey'];
        $config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        if (empty($config)){
            $id=$db_house_village_park_config->addOne($park_data);
        }else{
            $id=$db_house_village_park_config->save_one(['id'=>$config['id']],$park_data);
        }

        return $id;
    }


    /**
     * 查询车库列表
     * @author:zhubaodi
     * @date_time: 2022/3/9 15:05
     */
    public function getParkGarageList($data){
        $db_house_village_parking_garage=new HouseVillageParkingGarage();
        $db_house_village_parking_position=new HouseVillageParkingPosition();
        $db_house_new_charge_standard_bind=new HouseNewChargeStandardBind();
        $db_HouseNewChargeProject = new HouseNewChargeProject();
        $db_rule = new HouseNewChargeRule();
        $db_park_passage=new ParkPassage();
        $where[]=['village_id','=',$data['village_id']];
        $where[]=['status','=',1];
        if (!empty($data['garage_num'])){
            $where[]=['garage_num','=',$data['garage_num']];
        }
        $where_p = [];
        $where_p['c.charge_type'] = 'park_new';
        $where_p['p.village_id'] = $data['village_id'];
        $where_p['p.status'] = 1;
        $project_ids = $db_HouseNewChargeProject->getProjectColumn($where_p, 'p.id');
      //  print_r([$where_p,$project_ids]);exit;
        /*if (empty($project_ids)) {
            throw new \think\Exception("月租车收费项目不存在，请先添加月租车收费项目",1501);
        }*/
        $rule_id = $db_rule->getColumn(['village_id'=>$data['village_id'],'fees_type'=>4,'status'=>[1,2]],'id');
        if (!empty($data['garage_status'])&&!empty($project_ids)){
            $garage_id=$db_house_new_charge_standard_bind->getColumn(['village_id'=>$data['village_id'],'is_del'=>1,'rule_id'=>$rule_id,'project_id'=>$project_ids],'garage_id');
            //todo 查询是否绑定收费标准的车场
            if ($data['garage_status']==1){
                $where[]= ['garage_id','not in',$garage_id];
           }
            if ($data['garage_status']==2){
                $where[]= ['garage_id','in',$garage_id];
            }
        }
        $list=$db_house_village_parking_garage->getLists($where,'*',$data['page'],$data['limit']);

        if (!empty($list)){
            $list=$list->toArray();
        }
      //  print_r([$list,$where]);die;
        if (!empty($list)){
            foreach ($list as &$vv){
                $position_count=$db_house_village_parking_position->getCounts(['village_id'=>$data['village_id'],'garage_id'=>$vv['garage_id'],'position_pattern'=>2]);
                $vv['virtual_parking']=$position_count;
                if (!empty($project_ids)){
                    $garage_bind= $db_house_new_charge_standard_bind->getOne(['village_id'=>$data['village_id'],'is_del'=>1,'rule_id'=>$rule_id,'project_id'=>$project_ids,'garage_id'=>$vv['garage_id']]);
                }else{
                    $garage_bind=[];
                }
                if (!empty($garage_bind)){
                    $garage_bind=$garage_bind->toArray();
                }
               // print_r([$vv,$garage_bind]);die;
                if (!empty($garage_bind)){
                    $vv['status']='已绑定';
                }else{
                    $vv['status']='未绑定';
                }
                if ($vv['garage_addtime']>1){
                    $vv['garage_addtime']=date('Y-m-d',$vv['garage_addtime']);
                }
                $where1=[];
                $where1['passage_area']=$vv['garage_id'];
                $where1['area_type']=2;
                $vv['passage_count']=$db_park_passage->getCount($where1);
            }
        }
        $count = $db_house_village_parking_garage->getCount($where);
        $data1=[];
        $data1['list'] = $list;
        $data1['total_limit'] = $data['limit'];
        $data1['count'] = $count;
        return  $data1;
    }


    public function getParkGarageInfo($data){
        $db_house_village_parking_garage=new HouseVillageParkingGarage();
        $where['village_id']=$data['village_id'];
        $where['garage_id']=$data['garage_id'];
        $info=$db_house_village_parking_garage->getOne($where);
        return $info;
    }



    public function getParkConfigInfo($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $where['village_id']=$data['village_id'];
        $info=$db_house_village_park_config->getFind($where);
        return $info;
    }
    /**
     * 新版添加车位
     * @author:zhubaodi
     * @date_time: 2022/3/9 13:47
     */
    public function addParkPosition($data){
        $db_house_village_parking_garage=new HouseVillageParkingGarage();
        $db_house_village_parking_position=new HouseVillageParkingPosition();
        $where['village_id']=$data['village_id'];
        $where['garage_id']=$data['garage_id'];
        $garage_info=$db_house_village_parking_garage->getOne($where);
        if (empty($garage_info)){
            throw new \think\Exception("车库信息不存在");
        }
        $where1['village_id']=$data['village_id'];
        $where1['garage_id']=$data['garage_id'];
        $where1['position_pattern']=1;
        $position_count=$db_house_village_parking_position->getCounts($where1);
        if ($garage_info['position_count']<=$position_count){
            throw new \think\Exception("当前车库车位数量已达到设置的车位总数，无法添加车位");
        }
        $where1['position_num']=$data['position_num'];
        $position_info=$db_house_village_parking_position->getFind($where1);
        if (!empty($position_info)){
            throw new \think\Exception("车位号重复，无法添加车位");
        }
        $position_data=[];
        $position_data['village_id']=$data['village_id'];
        $position_data['garage_id']=$data['garage_id'];
        $position_data['position_num']=$data['position_num'];
        $position_data['position_area']=$data['position_area'];
        $position_data['position_note']=$data['position_note'];
        $position_data['position_pattern']=1;
        $id=$db_house_village_parking_position->addOne($position_data);
        if ($id>0&&$data['pigcms_id']>0){
            $data_bind['position_id'] = $id;
            $data_bind['user_id'] = $data['pigcms_id'];
            $data_bind['village_id'] = $data['village_id'];
            $db_house_village_bind_position=new HouseVillageBindPosition();
            $db_house_village_bind_position->addOne($data_bind);
        }
        return $id;
    }

    /**
     * 新版编辑车位
     * @author:zhubaodi
     * @date_time: 2022/3/9 13:47
     */
    public function editParkPosition($data){
        $db_house_village_parking_garage=new HouseVillageParkingGarage();
        $db_house_village_parking_position=new HouseVillageParkingPosition();
        $where['village_id']=$data['village_id'];
        $where['garage_id']=$data['garage_id'];
        $garage_info=$db_house_village_parking_garage->getOne($where);
        if (empty($garage_info)){
            throw new \think\Exception("车库信息不存在");
        }
        $where1=[
            ['village_id','=',$data['village_id']],
            ['garage_id','=',$data['garage_id']],
            ['position_num','=',$data['position_num']],
            ['position_id','<>',$data['position_id']],
        ];
        $position_info1=$db_house_village_parking_position->getFind($where1);
        if (!empty($position_info1)){
            throw new \think\Exception("车位号重复，无法添加车位");
        }
        $where11=[
            ['village_id','=',$data['village_id']],
            ['position_id','=',$data['position_id']],
        ];
        $position_info=$db_house_village_parking_position->getFind($where11);
        if (empty($position_info)){
            throw new \think\Exception("车位信息不存在，无法编辑车位");
        }
        if ($position_info['garage_id']!=$data['garage_id']){
            $where12['village_id']=$data['village_id'];
            $where12['garage_id']=$data['garage_id'];
            $where12['position_pattern']=1;
            $position_count=$db_house_village_parking_position->getCounts($where12);
            if ($garage_info['position_count']<=$position_count){
                throw new \think\Exception("当前车库车位数量已达到设置的车位总数，无法添加车位");
            }
        }
      //   print_r([$position_info->toArray(),$data,strtotime($data['end_time'].' 23:59:59')]);die;
        if ($position_info['village_id']==$data['village_id']&&$position_info['garage_id']==$data['garage_id']&&$position_info['position_num']==$data['position_num']&&$position_info['position_area']==$data['position_area']&&$position_info['position_note']==$data['position_note']&&$position_info['end_time']==strtotime($data['end_time'].' 23:59:59')){
            $id=1;
        }else{
            $position_data=[];
            $position_data['village_id']=$data['village_id'];
            $position_data['garage_id']=$data['garage_id'];
            $position_data['position_num']=$data['position_num'];
            $position_data['position_area']=$data['position_area'];
            $position_data['position_note']=$data['position_note'];
            if (!empty($data['end_time'])){
                $position_data['end_time']=strtotime($data['end_time'].' 23:59:59');
            }
            if (!empty($data['pigcms_id'])){
                $position_data['position_status']=2;
            }
            $id=$db_house_village_parking_position->saveOne(['position_id'=>$data['position_id']],$position_data);
        }
        // print_r([$id,$data['pigcms_id']]);exit;
        if ($id>0&&$data['pigcms_id']>0){
            $db_house_village_bind_position=new HouseVillageBindPosition();
            $bind_where=[];
            $bind_where['position_id'] =$data['position_id'];
            $bind_where['village_id'] = $data['village_id'];
            $bind_info=$db_house_village_bind_position->getOne($bind_where);
            if (empty($bind_info)){
                $data_bind=[];
                $data_bind['position_id'] = $data['position_id'];
                $data_bind['user_id'] = $data['pigcms_id'];
                $data_bind['village_id'] = $data['village_id'];
                $db_house_village_bind_position->addOne($data_bind);
            }else{
                $data_bind=[];
                $data_bind['user_id'] = $data['pigcms_id'];
                $db_house_village_bind_position->saveOne($bind_where,$data_bind);
            }
        }
        return $id;
    }

    public function delParkPosition($data){
        $db_house_village_parking_position=new HouseVillageParkingPosition();
        $id=$db_house_village_parking_position->delOne(['position_id'=>$data['position_id']]);
        return $id;
    }


    /**
     * 查询车位信息
     * @author:zhubaodi
     * @date_time: 2022/3/9 14:50
     */
    public function getPositionInfo($data){
        $db_house_village_parking_position=new HouseVillageParkingPosition();
        $position_info=$db_house_village_parking_position->getOne(['pp.position_id'=>$data['position_id']],'pp.*,pg.garage_num,bp.user_id,ub.name,ub.phone');
        if (!empty($position_info)){
            if ($position_info['position_status']==1){
                $position_info['position_status_txt']='空置';
            }elseif($position_info['position_status']==2){
                $position_info['position_status_txt']='已使用';
            }
            if ($position_info['end_time']>1){
                $position_info['end_time']=date('Y-m-d',$position_info['end_time']);
            }
        }
        return $position_info;
    }

    /**
     * 查询车库列表（不带分页）
     * @author:zhubaodi
     * @date_time: 2022/3/9 15:04
     */
    public function getGarageList($village_id){
        $db_house_village_parking_garage=new HouseVillageParkingGarage();
        $where['village_id']=$village_id;
        $where['status']=1;
        $list=$db_house_village_parking_garage->getLists($where,'garage_id,garage_num');
        $data1=[];
        $data1['list'] = $list;
        return  $data1;
    }

    /**
     * 查询车位列表
     * @author:zhubaodi
     * @date_time: 2022/3/9 16:18
     */
    public function getPositionList($data){
        $db_house_village_parking_garage=new HouseVillageParkingPosition();
        $where['pp.village_id']=$data['village_id'];
        $where['pp.position_pattern']=$data['position_pattern'];
        if (!empty($data['garage_id'])){
            $where['pp.garage_id']=$data['garage_id'];
        }
        if (!empty($data['position_num'])){
            $where['pp.position_num']=$data['position_num'];
        }
        if (!empty($data['position_status'])){
            $where['pp.position_status']=$data['position_status'];
        }
        $list=$db_house_village_parking_garage->getLists($where,'*',$data['page'],$data['limit']);
        if (!empty($list)){
            $list=$list->toArray();
            if (!empty($list)){
                foreach ($list as &$vv){
                    if (empty($vv['position_area'])){
                        $vv['position_area']='0.00';
                    }
                    if ($vv['position_status']==1){
                        $vv['position_status_txt']='空置';
                    }
                    if ($vv['position_status']==2){
                        $vv['position_status_txt']='已使用';
                    }
                    if ($vv['position_pattern']==1){
                        $vv['position_pattern_txt']='真实车位';
                    }else{
                        $vv['position_pattern_txt']='虚拟车位';
                    }
                }
            }
        }
        $count = $db_house_village_parking_garage->getCount($where);
        $data1=[];
        $data1['list'] = $list;
        $data1['total_limit'] = $data['limit'];
        $data1['count'] = $count;
        $data1['village_id'] = $data['village_id'];
        return  $data1;

    }


    public function getAddCarInfo($village_id){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_house_village_parking_position=new HouseVillageParkingPosition();
        $db_house_village_parking_garage=new HouseVillageParkingGarage();
        $house_village_park_config=$db_house_village_park_config->getFind(['village_id' => $village_id]);
        if ($house_village_park_config['park_sys_type'] == 'D3') {
            $parking_car_type_arr =$this->parking_d3_car_type_arr;
        } else {
            $parking_car_type_arr =$this->parking_car_type_arr;
            if ($house_village_park_config['is_park_month_type'] != 1) {
                unset($parking_car_type_arr[1], $parking_car_type_arr[2], $parking_car_type_arr[3], $parking_car_type_arr[4]);
            }
            if ($house_village_park_config['is_temporary_park_type'] != 1) {
                unset($parking_car_type_arr[13], $parking_car_type_arr[14], $parking_car_type_arr[15], $parking_car_type_arr[16]);
            }
        }
        $where['village_id'] = $village_id;
        $info_list =$db_house_village_parking_position->getList($where);
        $city_arr = array('京', '津', '冀', '晋', '蒙', '辽', '吉', '黑', '沪', '苏', '浙', '皖', '闽', '赣', '鲁', '豫', '鄂', '湘', '粤', '桂', '琼', '渝', '川', '贵', '云', '藏', '陕', '甘', '青', '宁', '新');
        $where['status'] = 1;
        $garage_list=$db_house_village_parking_garage->getLists($where);
        $db_brand_cars = new BrandCars();
        $brand_list = $db_brand_cars->getList([]);
        /*$brand = [];
        if (!empty($brand_list)) {
            $brand_list = $brand_list->toArray();
            $brand_list1 = $brand_list;
            $brand = [];
            $i = 0;
            $brand2 = [];
            foreach ($brand_list as $k => $v) {
                $brand1 = [];
                foreach ($brand_list1 as $kk => $vv) {
                    if ($vv['first_name'] == $v['first_name']) {
                        $brand2 ['value'] = $vv['brand_id'];
                        $brand2['label'] = $vv['brand_name'];
                        $brand1['children'][] = $brand2;
                        unset($brand_list1[$kk]);
                    }
                }

                if (!empty($brand1)) {
                    $brand1['value'] = $i;
                    $brand1['label'] = $v['first_name'];
                    unset($brand_list[$k]);
                    $brand[] = $brand1;
                    $i++;
                }

            }
        }*/
        $data=[];
        $data['brand'] = $brand_list;
        $data['garage_list']=$garage_list;
        $data['city_arr']=$city_arr;
        $data['village_park_config']=$house_village_park_config;
        $data['car_color_list']=$this->car_color;
        $data['relationship']=$this->relationship;
        $data['info_list']=$info_list;
        $data['parking_car_type_arr']=$parking_car_type_arr;

        return $data;
    }

    public function getUserInfo($data){
        $db_house_village_user_bind=new HouseVillageUserBind();
        $where['village_id']=$data['village_id'];
        $where['type']=[0,3];
        $where['status']=1;
        $whereOr='name like "%'.$data['value'].'%" or phone like "%'.$data['value'].'%"';
        //$whereOr['phone']=$data['value'];
        $list=$db_house_village_user_bind->getLists($where,$whereOr,'pigcms_id,village_id,uid,usernum,name,phone');
        return $list;
    }

    public function getCarInfo($data){
        $db_house_village_ParkIng_car=new HouseVillageParkingCar();
        $db_house_village_ParkIng_garage=new HouseVillageParkingGarage();
        $db_house_village_ParkIng_position=new HouseVillageParkingPosition();
        $db_house_village_user_vacancy=new HouseVillageUserVacancy();
        $where['c.village_id']=$data['village_id'];
        $where['c.car_id']=$data['car_id'];
        $field='c.*,b.user_id,b.relationship,u.pigcms_id,u.uid,u.name,u.phone,u.vacancy_id,u.status,u.type';
        $list=$db_house_village_ParkIng_car->getLists($where,$field);
        $list['roomArr']=[];
        if (empty($list['room_id'])){
            $list['binding_type']=2;
        }else{
            $list['binding_type']=1;
            $room_info=$db_house_village_user_vacancy->getOne(['pigcms_id'=>$list['room_id']]);
            if(!empty($room_info)){
                $list['roomArr']=[$room_info['single_id'],$room_info['floor_id'],$room_info['layer_id'],$room_info['pigcms_id']];
            }
        }
        if (!empty($list['car_brands'])){
            $arr_brans=explode('-',$list['car_brands']);
            $list['brands_type']=$arr_brans[0];
            $list['brands']=$arr_brans[1];

        }else{
            $list['brands_type']='';
            $list['brands']='';
        }
        $list['garage_id']='';
        $list['end_time']=$list['end_time']>0?date('Y-m-d',$list['end_time']):'';
        if (!empty($list['car_position_id'])){
          $garage_id=  $db_house_village_ParkIng_position->getFind(['position_id'=>$list['car_position_id']],'position_id,garage_id,position_num');
          if (!empty($garage_id['garage_id'])){
              $garage_info=$db_house_village_ParkIng_garage->getOne(['garage_id'=>$garage_id['garage_id'],'status'=>1]);
              if (empty($garage_info)){
                  $list['garage_id']='';
              }else{
                  $list['garage_id']=$garage_id['garage_id'];
              }

          }
          if (empty($garage_id)){
              $list['car_position_id']='';
          }

            /*if (!empty($garage_id['position_num'])){
                $list['car_position_id']=$garage_id['position_num'];
            }*/
        }
        return $list;
    }

    public function addCar($data){
        $db_house_village_user_bind=new HouseVillageUserBind();
        $db_house_village_parking_car=new HouseVillageParkingCar();
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_house_village_parking_position=new HouseVillageParkingPosition();
        $db_house_village_bind_car=new HouseVillageBindCar();
        $db_park_system=new ParkSystem();
        if (!empty($data['end_time'])){
            $data['end_time']=strtotime($data['end_time'].' 23:59:59');
        }
        $res =$db_house_village_parking_car->getFind(['car_number' => $data['car_number'], 'province' => $data['province'], 'village_id' => $data['village_id']]);
        if ($res) {
            throw new \think\Exception("车牌号已存在，无法添加车辆");
        }
        if ($data['car_stop_num']) {
            $res =$db_house_village_parking_car->getFind(['car_stop_num' => $data['car_stop_num'], 'village_id' => $data['village_id']]);
            if ($res) {
                throw new \think\Exception("停车卡号已存在，无法添加车辆");
            }
        }
        //todo 车位号为空是 为临时车
        if (empty($data['car_position_id'])) {
            $postData['garage_id'] =  $data['garage_id'];
            $postData['position_status'] = 2;
            $postData['position_num'] = $data['car_number'];
            $postData['position_type'] = 3;
            $postData['village_id'] = $data['village_id'];
            $postData['start_time'] = time();
            $postData['end_time'] = $data['end_time'];
            $postData['position_pattern'] = 2;
            $position_id = $db_house_village_parking_position->addOne($postData);
            $data['car_position_id'] = $position_id;
        }else{
            $parking_position=$db_house_village_parking_position->getFind(['position_id' => $data['car_position_id'],'village_id' => $data['village_id']]);
            if(!empty($parking_position['position_id'])){
                $data['car_position_id'] =$parking_position['position_id'];
            }
        }
        $house_village_park_config=$db_house_village_park_config->getFind(['village_id' => $data['village_id']]);
        // 如果添加了到期时间 且 到期时间大于当前时间 且开启了智慧停车功能  同步至设备
        $park_versions = $house_village_park_config['park_versions'];
        $is_park_month_type = $house_village_park_config['is_park_month_type'];
        if ($data['car_position_id'] > 0) {
            $parking_position=$db_house_village_parking_position->getFind(['position_id' => $data['car_position_id'],'village_id' => $data['village_id']]);
            if (empty($parking_position)){
                $postData['garage_id'] =  $data['garage_id'];
                $postData['position_status'] = 2;
                $postData['position_num'] = $data['car_number'];
                $postData['position_type'] = 3;
                $postData['village_id'] = $data['village_id'];
                $postData['start_time'] = time();
                $postData['end_time'] = $data['end_time'];
                $postData['position_pattern'] = 2;
                $position_id = $db_house_village_parking_position->addOne($postData);
                $data['car_position_id'] = $position_id;
            }else{
                $data['car_position_id'] =$parking_position['position_id'];
            }
            //todo 停车费版本开启新版
           if ($parking_position && 2 != $parking_position['position_pattern'] && !$data['end_time'] && $parking_position['end_time']) {
                $data['end_time'] = $parking_position['end_time'];
            } elseif ($parking_position && 2 != $parking_position['position_pattern'] && $data['end_time'] && $parking_position['end_time'] && intval($data['end_time']) < $parking_position['end_time'] && $park_versions == 2) {
               throw new \think\Exception('到期时间不得小于当前停车位到期时间，到期时间：' . date('Y-m-d', $parking_position['end_time']));
           }
            $park_num =$db_house_village_parking_car->get_village_car_num(['car_position_id' => $data['car_position_id'],'village_id' => $data['village_id']]);
        }
        if ($data['binding_type']==2){
            $user_bind= $db_house_village_user_bind->getSumBills([ 'village_id' =>$data['village_id'], 'pigcms_id' => $data['pigcms_id'], 'type' =>  [0, 1, 2, 3], 'status' => 1],'pigcms_id,vacancy_id');
            if (empty($user_bind)) {
                throw new \think\Exception("该房间暂无业主，无法添加车辆");
            }
            $village_user_bind[]=$user_bind['pigcms_id'];
            $order['room_id']=$user_bind['vacancy_id'];
        }else{
            $user_bind= $db_house_village_user_bind->getSumBills([ 'village_id' =>$data['village_id'], 'vacancy_id' => $data['room_data'],  'type'=>[0,1,2,3], 'status' => 1],'pigcms_id');
            if(empty($user_bind)){
                throw new \think\Exception("该房间暂无人员");
            }
            $data['room_id'] = $data['room_data'];
            $order['room_id']=$data['room_id'];
        }
        if (empty($data['car_position_id_path'])){
            $data['car_position_id_path']=$data['car_position_id'];
        }

        $village_user_bind[]=$user_bind['pigcms_id'];
        $order['room_id']=$user_bind['vacancy_id'];
        unset($data['binding_type']);
        $relationship=$data['relationship'];
        unset($data['relationship']);
         unset($data['room_data']);
         unset($data['pigcms_id']);
        unset($data['garage_id']);
         $data['car_addtime']=time();
        $data['examine_time']=time();
        $result = $db_house_village_parking_car->addHouseVillageParkingCar($data);
        if ($result){
            //同步白名单到设备上
            if (!empty($data['end_time'])){
                $white_record=[
                    'village_id'=>$data['village_id'],
                    'car_number'=>$data['province'].$data['car_number']
                ];
                (new HouseVillageParkingService())->addWhitelist($white_record);
            }
            if (!empty($village_user_bind)) {
                foreach ($village_user_bind as $v) {
                    $db_house_village_bind_car->addOne(['village_id' => $data['village_id'], 'user_id' => $v, 'car_id' => $result,'relationship'=>$relationship]);
                }
            }
            // 对应车位改为已使用
            if ($data['car_position_id']) {
                $db_house_village_parking_position->saveOne(['position_id' => $data['car_position_id'],'village_id' => $data['village_id']],['position_status'=>2]);
            }
            if ($park_versions && 2 == $park_versions && $parking_position) {
                $park_system=$db_park_system->getFind(['park_id' => $data['village_id']]);
                invoke_cms_model('House_village_parking_car/carToDevice', [$result, $data,$data['village_id'], $park_versions, $park_system, $parking_position,$house_village_park_config], true);
            }
            if($data['car_position_id'] && $data['end_time']) {
                $park_position_set = [
                    'end_time' => $data['end_time']
                ];
                $db_house_village_parking_position->saveOne(['position_id' => $data['car_position_id'],'village_id' => $data['village_id']],$park_position_set);
            }
        }
        return $result;
    }

    public function editCar($data){
        $db_house_village_user_bind=new HouseVillageUserBind();
        $db_house_village_parking_car=new HouseVillageParkingCar();
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_house_village_parking_position=new HouseVillageParkingPosition();
        $db_house_village_bind_car=new HouseVillageBindCar();
        $db_house_village_bind_position=new HouseVillageBindPosition();
        $db_park_system=new ParkSystem();
        $data['examine_time']=time();
        if (!empty($data['end_time'])){
            $data['end_time']=strtotime($data['end_time'].' 23:59:59');
        }
        $res =$db_house_village_parking_car->getFind(['car_id' => $data['car_id'], 'village_id' => $data['village_id']]);
        //$res =$db_house_village_parking_car->getFind(['car_number' => $data['car_number'], 'province' => $data['province'], 'village_id' => $data['village_id']]);
        if (empty($res)) {
            throw new \think\Exception("车牌号不存在，无法修改车辆");
        }

        //todo 车位号为空是 为临时车
        if (empty($data['car_position_id'])) {
            $postData['garage_id'] =$data['garage_id'];
            $postData['position_status'] = 2;
            $postData['position_num'] = $data['car_number'];
            $postData['position_type'] = 3;
            $postData['village_id'] = $data['village_id'];
            $postData['start_time'] = time();
            $postData['end_time'] = $data['end_time'];
            $postData['position_pattern'] = 2;
            $position_id = $db_house_village_parking_position->addOne($postData);
            $data['car_position_id'] = $position_id;
        }else{
            $parking_position=$db_house_village_parking_position->getFind(['position_id' => $data['car_position_id'],'village_id' => $data['village_id']]);
            if(!empty($parking_position['position_id'])){
                    $data['car_position_id'] =$parking_position['position_id'];
                }
        }
        $house_village_park_config=$db_house_village_park_config->getFind(['village_id' => $data['village_id']]);
        // 如果添加了到期时间 且 到期时间大于当前时间 且开启了智慧停车功能  同步至设备
        $park_versions = $house_village_park_config['park_versions'];
        $is_park_month_type = $house_village_park_config['is_park_month_type'];
        if (!empty($data['car_position_id'])) {
            $parking_position=$db_house_village_parking_position->getFind(['position_id' => $data['car_position_id'],'village_id' => $data['village_id']]);
            if (empty($parking_position)){
                $postData['garage_id'] =  $data['garage_id'];
                $postData['position_status'] = 2;
                $postData['position_num'] = $data['car_number'];
                $postData['position_type'] = 3;
                $postData['village_id'] = $data['village_id'];
                $postData['start_time'] = time();
                $postData['end_time'] = $data['end_time'];
                $postData['position_pattern'] = 2;
                $position_id = $db_house_village_parking_position->addOne($postData);
                $data['car_position_id'] = $position_id;
            }else{
                $data['car_position_id'] =$parking_position['position_id'];
            }
            //todo 停车费版本开启新版
            if ($parking_position && 2 != $parking_position['position_pattern'] && !$data['end_time'] && $parking_position['end_time']) {
                $data['end_time'] = $parking_position['end_time'];
            } elseif ($parking_position && 2 != $parking_position['position_pattern'] && $data['end_time'] && $parking_position['end_time'] && intval($data['end_time']) < $parking_position['end_time'] && $park_versions == 2) {
                throw new \think\Exception('到期时间不得小于当前停车位到期时间，到期时间：' . date('Y-m-d', $parking_position['end_time']));
            }
            $park_num =$db_house_village_parking_car->get_village_car_num(['car_position_id' => $data['car_position_id'],'village_id' => $data['village_id']]);
        }
        if ($data['binding_type']==2){
            $user_bind= $db_house_village_user_bind->getSumBills([ 'village_id' =>$data['village_id'], 'pigcms_id' => $data['pigcms_id'], 'type' => [0, 1, 2, 3], 'status' => 1],'pigcms_id,vacancy_id,uid');
            if (empty($user_bind)) {
                throw new \think\Exception("该房间暂无业主，无法添加车辆");
            }
            $village_user_bind[]=$user_bind['pigcms_id'];
            $order['room_id']=$user_bind['vacancy_id'];
        }else{

            $user_bind= $db_house_village_user_bind->getSumBills([ 'village_id' =>$data['village_id'], 'vacancy_id' => $data['room_data'],  'type'=>[0,1,2,3], 'status' => 1],'pigcms_id,uid');
          //   print_r($user_bind);exit;
            if(empty($user_bind)){
                throw new \think\Exception("该房间暂无人员");
            }
            $data['room_id'] = $data['room_data'];
            $order['room_id']=$data['room_id'];
        }
        if (empty($data['car_position_id_path'])){
            $data['car_position_id_path']=$data['car_position_id'];
        }
        $village_user_bind[]=$user_bind['pigcms_id'];
        $order['room_id']=$user_bind['vacancy_id'];
        unset($data['binding_type']);
        $relationship=$data['relationship'];
        $pigcms_id=$data['pigcms_id'];
        unset($data['relationship']);
        unset($data['room_data']);
        unset($data['pigcms_id']);
        unset($data['garage_id']);
        $result = $db_house_village_parking_car->editHouseVillageParkingCar(['car_id'=>$data['car_id'],'village_id' => $data['village_id']],$data);
        if ($result){
            //同步白名单到设备上
            if (!empty($data['end_time'])){
                $white_record=[
                    'village_id'=>$data['village_id'],
                    'car_number'=>$res['province'].$res['car_number']
                ];
                (new HouseVillageParkingService())->addWhitelist($white_record);
            }
            if (!empty($village_user_bind)) {
                $bing_info=$db_house_village_bind_car->getFind(['village_id' => $data['village_id'],  'car_id' => $data['car_id']]);
                if (!empty($bing_info)){
                    $db_house_village_bind_car->saveOne(['village_id' => $data['village_id'],  'car_id' => $data['car_id']],['relationship'=>$relationship,'user_id' => $pigcms_id,'uid'=>$user_bind['uid']]);
                }else{
                    $db_house_village_bind_car->addOne(['village_id' => $data['village_id'], 'car_id' => $data['car_id'], 'relationship'=>$relationship,'user_id' => $pigcms_id,'uid'=>$user_bind['uid']]);
                }
            }
            // 对应车位改为已使用
            if ($data['car_position_id']) {
                $db_house_village_parking_position->saveOne(['position_id' => $data['car_position_id'],'village_id' => $data['village_id']],['position_status'=>2]);
                $position_info=$db_house_village_parking_car->get_column(['car_position_id'=>$res['car_position_id']],'car_id');
                $bind_position=$db_house_village_bind_position->getOne(['position_id' => $res['car_position_id'],'village_id' => $data['village_id']]);
                if (empty($position_info)&&empty($bind_position)){
                    $db_house_village_parking_position->saveOne(['position_id' => $res['car_position_id'],'village_id' => $data['village_id']],['position_status'=>1]);
                }
            }
            if ($park_versions && 2 == $park_versions && $parking_position) {
                $park_system=$db_park_system->getFind(['park_id' => $data['village_id']]);
                invoke_cms_model('House_village_parking_car/carToDevice', [$result, $data, $data['village_id'], $park_versions, $park_system, $parking_position,$house_village_park_config], true);
            }
            if($data['car_position_id'] && $data['end_time']) {
                $park_position_set = [
                    'end_time' => $data['end_time']
                ];
                $db_house_village_parking_position->saveOne(['position_id' => $data['car_position_id'],'village_id' => $data['village_id']],$park_position_set);
            }
        }
        return $result;
    }

    public function delCar($data){
        $db_house_village_bind_car=new HouseVillageBindCar();
        $db_house_village_parking_car=new HouseVillageParkingCar();
        $db_house_village_parking_position=new HouseVillageParkingPosition();
        $db_house_village_bind_position=new HouseVillageBindPosition();
        $bind_info=$db_house_village_bind_car->getFind(['car_id'=>$data['car_id']]);
        $car_info=$db_house_village_parking_car->getFind(['car_id'=>$data['car_id']]);
        $res=0;
        if (empty($car_info)){
            return $res;
        }
        if (!empty($bind_info)){
           $res1= $db_house_village_bind_car->delOne(['car_id'=>$data['car_id']]);
           if ($res1>0){
              $res= $db_house_village_parking_car->delHouseVillageParkingCar(['car_id'=>$data['car_id']]);
           }
        }else{
            $res= $db_house_village_parking_car->delHouseVillageParkingCar(['car_id'=>$data['car_id']]);
        }
        if ($res>0){
            $bind_position=$db_house_village_bind_position->getOne(['position_id' => $car_info['car_position_id'],'village_id' => $car_info['village_id']]);
            if (!empty($car_info['car_position_id'])&&empty($bind_position)){
                $db_house_village_parking_position->saveOne(['position_id' => $car_info['car_position_id'],'village_id' => $car_info['village_id']],['position_status'=>1]);
            }
            //同步删除设备上的白名单
                $white_record=[
                    'village_id'=>$data['village_id'],
                    'car_number'=>$car_info['province'].$car_info['car_number']
                ];
                (new HouseVillageParkingService())->delWhitelist($white_record);
        }
        return $res;
    }


    public function getCarlist($data){
        $db_house_village_parking_car=new HouseVillageParkingCar();
        $db_house_village_user_bind=new HouseVillageUserBind();
        $db_house_village_bind_car=new HouseVillageBindCar();
        $where=[];
        if (!empty($data['search_type'])&&!empty($data['search_value'])){
            switch ($data['search_type']) {
                case '1'://车牌号
                    $car_number_1 = preg_replace("/[\x{4e00}-\x{9fa5}]/iu", "", trim($data['search_value'])); //这样是去掉汉字
                    $where[] =['a.car_number','like','%' . $car_number_1 . '%'] ;
                    break;
                case '2': //使用状态
                    //todo 待修改
                    $where[] =['a.car_stop_num','like', '%' . $data['search_value'] . '%'] ;
                    break;
                case '3'://车位号
                    $where[] =['b.position_num','like', '%' . $data['search_value'] . '%'] ;
                    break;
            }
        }
        $where[] =['a.village_id','=',$data['village_id']] ;
        $field = 'a.*,b.position_num,g.garage_num';
        $order = 'a.car_id DESC,a.car_addtime DESC ';
        $info_list=$db_house_village_parking_car->getList($where,$field,$data['page'],$data['limit'],$order);

        if (!empty($info_list)){
            $info_list=$info_list->toArray();
        }
       // print_r($info_list);die;
        if (!empty($info_list)) {
            foreach ($info_list as $k => &$v) {
                $bind_car =$db_house_village_bind_car->getFind(['car_id' => $v['car_id'], 'village_id' => $v['village_id']]);
                if (!empty($bind_car)) {
                    $v['bind_car_status'] = 1;
                    $v['bind_car_s'] = 1;
                    $v['relationship']=$bind_car['relationship']>0?$this->relationship[$bind_car['relationship']]:'--';
                } else {
                    $v['bind_car_status'] = 2;
                    $v['bind_car_s'] = 0;
                    $v['relationship']='--';
                }
                $v['car_number']=$v['province'].$v['car_number'];
                $v['car_addtime']=date('Y-m-d H:i:s',$v['car_addtime']);
                $v['examine_time']=$v['examine_time']<=1?'--':date('Y-m-d H:i:s',$v['examine_time']);
                $v['examine_status']=$v['examine_status']==1?'已审核':($v['examine_status']==2?'拒绝':'待审核');
                $v['end_time'] = $v['end_time']>1 ? date('Y-m-d', $v['end_time']) : '--';

            }
        }

        $count=$db_house_village_parking_car->getCount($where);
        $data1=[];
        $data1['list'] = $info_list;
        $data1['total_limit'] = $data['limit'];
        $data1['count'] = $count;
        $data1['village_id'] = $data['village_id'];
        return $data1;
    }

    public function addPassage($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_park_passage=new ParkPassage();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        if($village_park_config['park_sys_type']!='D5'){
            if(empty($data['channel_number'])){
                throw new \think\Exception("通道编号不能为空");
            }
        }
        $where11=[
            ['village_id','=',$data['village_id']],
            ['channel_number','=',$data['channel_number']],
        ];
        $passage_info=$db_park_passage->getFind($where11);
        if (!empty($passage_info)){
            throw new \think\Exception("通道号不能重复");
        }
        $data1['passage_name'] =  $data['passage_name'];
        $data1['channel_number'] = $data['channel_number'];
        $data1['device_number'] = $data['device_number'];
        if (!empty($data['long_lat'])){
            $long_lat = explode(',', $data['long_lat']);
            $data1['long'] = $long_lat[0];
            $data1['lat'] = $long_lat[1];
        }
        $data1['status'] = $data['status'];
        $data1['passage_direction'] = $data['passage_direction'];
        $data1['passage_label'] = $data['passage_label'];
        $data1['passage_area'] =$data['passage_area'];
        $data1['area_type'] = $data['area_type'];
        $data1['village_id'] =  $data['village_id'];
        $data1['park_sys_type'] = $village_park_config['park_sys_type'];
        $res = $db_park_passage->addOne($data1);
        return $res;
    }

    public function editPassage($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_park_passage=new ParkPassage();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        if($village_park_config['park_sys_type']!='D5'){
            if(empty($data['channel_number'])){
                throw new \think\Exception("通道编号不能为空");
            }
        }
        $where11=[
            ['village_id','=',$data['village_id']],
            ['channel_number','=',$data['channel_number']],
            ['id','<>',$data['id']]
        ];
        $passage_info=$db_park_passage->getFind($where11);
        if (!empty($passage_info)){
            throw new \think\Exception("通道号不能重复");
        }
        $data1['passage_name'] =  $data['passage_name'];
        $data1['channel_number'] = $data['channel_number'];
        $data1['device_number'] = $data['device_number'];
        if (!empty($data['long_lat'])){
            $long_lat = explode(',', $data['long_lat']);
            $data1['long'] = $long_lat[0];
            $data1['lat'] = $long_lat[1];
        }
        $data1['status'] = $data['status'];
        $data1['passage_direction'] = $data['passage_direction'];
        $data1['passage_label'] = $data['passage_label'];
        $data1['passage_area'] =$data['passage_area'];
        $data1['area_type'] = $data['area_type'];
        $data1['park_sys_type'] = $village_park_config['park_sys_type'];
        $res = $db_park_passage->save_one(['id'=>$data['id']],$data1);
        return $res;
    }


    public function delPassage($passage_id){
        $db_park_passage=new ParkPassage();
        $passage_info=$db_park_passage->getFind(['id'=>$passage_id]);
        if (empty($passage_info)){
            throw new \think\Exception("通道信息不存在");
        }
        $res = $db_park_passage->del_one(['id'=>$passage_id]);
        return $res;
    }

    /**
     * 添加标签分组
     * @author:zhubaodi
     * @date_time: 2022/3/10 14:28
     */
    public function addLabelCat($data){
        $db_house_village_label_cat=new HouseVillageLabelCat();
        $cat_info=$db_house_village_label_cat->get_one(['cat_name'=>$data['cat_name'],'village_id'=>$data['village_id'],'status'=>[1,2]]);
        if (!empty($cat_info)){
            throw new \think\Exception("标签分组名称重复，无法添加");
        }
        $data_label=[];
        $data_label['cat_function']=$data['cat_function'];
        $data_label['village_id']=$data['village_id'];
        $data_label['cat_name']=$data['cat_name'];
        $data_label['status']=1;
        $id=$db_house_village_label_cat->addOne($data_label);
        return $id;
    }

    /**
     * 编辑标签分类
     * @author:zhubaodi
     * @date_time: 2022/3/10 15:11
     */
    public function editLabelCat($data){
        $db_house_village_label_cat=new HouseVillageLabelCat();
        $where=[];
        $where=[
            ['cat_name','=',$data['cat_name']],
            ['village_id','=',$data['village_id']],
            ['status','in',[1,2]],
            ['cat_id','<>',$data['cat_id']],
        ];
        $cat_info=$db_house_village_label_cat->get_one($where);
        if (!empty($cat_info)){
            throw new \think\Exception("标签分组名称重复，无法添加");
        }
        $data_label=[];
        $data_label['cat_function']=$data['cat_function'];
        $data_label['cat_name']=$data['cat_name'];
        $id=$db_house_village_label_cat->save_one(['cat_id'=>$data['cat_id']],$data_label);
        return $id;
    }

    /**
     * 编辑标签分类
     * @author:zhubaodi
     * @date_time: 2022/3/10 15:11
     */
    public function getLabelCatInfo($data){
        $db_house_village_label_cat=new HouseVillageLabelCat();
        $where=[];
        $where=[
            ['village_id','=',$data['village_id']],
            ['status','in',[1,2]],
            ['cat_id','=',$data['cat_id']],
        ];
        $cat_info=$db_house_village_label_cat->get_one($where);
        return $cat_info;
    }

    /**
     * 删除标签分类
     * @author:zhubaodi
     * @date_time: 2022/3/10 15:11
     */
    public function delLabelCat($cat_id){
        $db_house_village_label_cat=new HouseVillageLabelCat();
        $res=$db_house_village_label_cat->save_one(['cat_id'=>$cat_id],['status'=>4]);
        return $res;
    }

    /**
     * 添加标签
     * @author:zhubaodi
     * @date_time: 2022/3/10 15:11
     */
    public function addLabel($data){
        $db_house_village_label_cat=new HouseVillageLabelCat();
        $db_house_village_label=new HouseVillageLabel();
        if ($data['cat_id']!=99999){
            $cat_info=$db_house_village_label_cat->get_one(['cat_id'=>$data['cat_id']]);
            if (empty($cat_info)){
                throw new \think\Exception("标签分组信息不存在");
            }
        }
        $label_info=$db_house_village_label->get_one(['label_name'=>$data['label_name'],'village_id'=>$data['village_id'],'is_delete'=>0,'cat_id'=>$data['cat_id']]);
        if (!empty($label_info)){
            throw new \think\Exception("标签名称重复，无法添加");
        }
        $data_label=[];
        $data_label['cat_id']=$data['cat_id'];
        $data_label['village_id']=$data['village_id'];
        $data_label['label_name']=$data['label_name'];
        $data_label['create_at']=time();
        $data_label['update_at']=time();
        $id=$db_house_village_label->addOne($data_label);
        return $id;
    }

    /**
     * 编辑标签
     * @author:zhubaodi
     * @date_time: 2022/3/10 15:11
     */
    public function editLabel($data){
        $db_house_village_label_cat=new HouseVillageLabelCat();
        $db_house_village_label=new HouseVillageLabel();
        $label_info1=$db_house_village_label->get_one(['id'=>$data['label_id']]);
        if ($data['cat_id']==99999){
            $data['cat_id']=$label_info1['cat_id'];
        }

        $cat_info=$db_house_village_label_cat->get_one(['cat_id'=>$data['cat_id']]);
        if (empty($cat_info)){
            throw new \think\Exception("标签分组信息不存在");
        }
        $where=[
            ['cat_id','=',$data['cat_id']],
            ['label_name','=',$data['label_name']],
            ['village_id','=',$data['village_id']],
            ['is_delete','=',0],
            ['id','<>',$data['label_id']],
        ];
        $label_info=$db_house_village_label->get_one($where);
        if (!empty($label_info)){
            throw new \think\Exception("标签名称重复，无法添加");
        }
        $data_label=[];
        $data_label['cat_id']=$data['cat_id'];
        $data_label['label_name']=$data['label_name'];
        $data_label['create_at']=time();
        $data_label['update_at']=time();
        $id=$db_house_village_label->save_one(['id'=>$data['label_id']],$data_label);
        return $id;
    }

    /**
     * 移动标签
     * @author:zhubaodi
     * @date_time: 2022/3/10 15:11
     */
    public function moveLabel($data){
        $db_house_village_label_cat=new HouseVillageLabelCat();
        $db_house_village_label=new HouseVillageLabel();
        if ($data['cat_id']!=99999){
            $cat_info=$db_house_village_label_cat->get_one(['cat_id'=>$data['cat_id']]);
            if (empty($cat_info)){
                throw new \think\Exception("标签分组信息不存在");
            }
        }
        $arr['count']=0;
        $arr['msg']='';
      //   print_r($data['label_id']);exit;
        foreach ($data['label_id'] as $vv){
            $label_info1=$db_house_village_label->get_one(['id'=>$vv]);
            $where=[];
            $where=[
                ['cat_id','=',$data['cat_id']],
                ['label_name','=',$label_info1['label_name']],
                ['village_id','=',$data['village_id']],
                ['is_delete','=',0],
                ['id','<>',$vv],
            ];
            $label_info=$db_house_village_label->get_one($where);
            if (!empty($label_info)){
                $arr['msg']=$arr['msg'].'标签名称【'.$label_info1['label_name'].'】重复，无法移动';
            }else{
                $data_label=[];
                $data_label['cat_id']=$data['cat_id'];
                $data_label['update_at']=time();
                $db_house_village_label->save_one(['id'=>$vv],$data_label);
                $arr['count']++;
            }

        }

        return $arr;
    }

    /**
     * 删除标签
     * @author:zhubaodi
     * @date_time: 2022/3/10 15:10
     */
    public function delLabel($label_id){
        $db_house_village_label=new HouseVillageLabel();
        $res=$db_house_village_label->save_one(['id'=>$label_id],['is_delete'=>1]);
        return $res;
    }

    /**
     * 查询标签信息
     * @author:zhubaodi
     * @date_time: 2022/3/10 15:10
     */
    public function getLabelInfo($label_id){
        $db_house_village_label=new HouseVillageLabel();
        $db_house_village_label_cat=new HouseVillageLabelCat();
        $res=$db_house_village_label->get_one(['id'=>$label_id]);
        $res['cat_name']='未分组';
        if (!empty($res['cat_id'])){
            $cat_info=$db_house_village_label_cat->get_one(['cat_id'=>$res['cat_id']]);
            if (!empty($cat_info)){
                if ($cat_info['status']==4){
                    $res['cat_name']='未分组';
                    $res['cat_id']=99999;
                }else{
                    $res['cat_name']=$cat_info['cat_name'];
                }
            }
        }
        return $res;
    }


    /**
     * 查询标签列表
     * @author:zhubaodi
     * @date_time: 2022/3/10 15:21
     */
    public function getLabelList($data){
        $db_house_village_label=new HouseVillageLabel();
        $where1=[];
        if (isset($data['cat_id']) &&  $data['cat_id']==99999){
//            $where[]=['l.village_id'=>$data['village_id']];
//            $where[]=['l.is_delete'=>0];
//            $where[]=['c.status'=>4];
//            $where1[]=['l.village_id'=>$data['village_id']];
//            $where1[]=['l.is_delete'=>0];
//            $where1[]=['l.cat_id'=>$data['cat_id']];
            $where=['l.village_id'=>$data['village_id'],'l.is_delete'=>0,'c.status'=>4];
            $where1=['l.cat_id'=>$data['cat_id']];
        }else{
            $where=[['l.village_id','=',$data['village_id']],['l.is_delete','=',0]];
            if(isset($data['cat_id']) && $data['cat_id']>0){
                $where[]=['l.cat_id','=',$data['cat_id']];
            }else{
                $where[]=['l.cat_id','>',0];
            }
        }
        $label_list=$db_house_village_label->getList($where,'l.label_name,l.id,c.cat_name',$data['page'],$data['limit'],'l.id desc',$where1);
       if (!empty($label_list)){
           $label_list=$label_list->toArray();
       }
        if (!empty($label_list)){
            if ($data['cat_id']==99999){
                foreach ($label_list as &$v){
                    $v['cat_name']='未分组';
                }
            }
        }
        $count=$db_house_village_label->getCounts($where,$where1);
        $data1=[];
        $data1['list'] = $label_list;
        $data1['total_limit'] = $data['limit'];
        $data1['count'] = $count;
        return $data1;
    }

    /**
     * 查询标签分类列表
     * @author:zhubaodi
     * @date_time: 2022/3/10 15:21
     */
    public function getLabelCatList($data){
        $db_house_village_label_cat=new HouseVillageLabelCat();
        $cat_list=$db_house_village_label_cat->getList(['village_id'=>$data['village_id'],'status'=>[1,2]],'cat_id,cat_name');
        if (!empty($cat_list)){
            $cat_list=$cat_list->toArray();
        }
        return $cat_list;
    }
    /**
     * 查询标签分类列表
     * @author:zhubaodi
     * @date_time: 2022/3/10 15:21
     */
    public function getLabelCatsList($data){
        $db_house_village_label_cat=new HouseVillageLabelCat();
        $cat_list=$db_house_village_label_cat->getList(['village_id'=>$data['village_id'],'status'=>[1,2]],'cat_id,cat_name');
        if (!empty($cat_list)){
            $cat_list=$cat_list->toArray();
        }
        if (!empty($cat_list)){
            $v['cat_id']=99999;
            $v['cat_name']='未分组';
            $cat_list[]=$v;
        }
        return $cat_list;
    }

    /**
     * 添加免费车
     * @author:zhubaodi
     * @date_time: 2022/3/10 16:00
     */
    public function addFreeCar($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_house_village_park_free=new HouseVillageParkFree();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $data1['park_type'] = $data['park_type'];
        $data1['first_name'] = $data['first_name'];
        $data1['last_name'] = $data['last_name'];
        $data1['free_park'] = $data['free_park'];
        $data1['village_id'] = $data['village_id'];
        $data1['park_sys_type'] = $village_park_config['park_sys_type'];
        $data1['addTime'] = time();
        $data1['updateTime'] = time();
        $res =$db_house_village_park_free->addOne($data1);
       return $res;
    }

    /**
     * 添加免费车
     * @author:zhubaodi
     * @date_time: 2022/3/10 16:00
     */
    public function editFreeCar($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_house_village_park_free=new HouseVillageParkFree();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $data1['park_type'] = $data['park_type'];
        $data1['first_name'] = $data['first_name'];
        $data1['last_name'] = $data['last_name'];
        $data1['free_park'] = $data['free_park'];
        $data1['park_sys_type'] = $village_park_config['park_sys_type'];
        $data1['updateTime'] = time();
        $res =$db_house_village_park_free->save_one(['id'=>$data['id']],$data1);
        return $res;
    }

    /**
     * 删除免费车
     * @author:zhubaodi
     * @date_time: 2022/3/10 16:09
     */
    public function delFreeCar($free_id){
        $db_house_village_park_free=new HouseVillageParkFree();
        $res=$db_house_village_park_free->del_one(['id'=>$free_id]);
        return $res;
    }


    /**
     * 删除免费车
     * @author:zhubaodi
     * @date_time: 2022/3/10 16:09
     */
    public function getFreeCarInfo($data){
        $db_house_village_park_free=new HouseVillageParkFree();
        $res=$db_house_village_park_free->getFind(['id'=>$data['free_id']]);
        return $res;
    }

    /**
     * 查询免费车列表
     * @author:zhubaodi
     * @date_time: 2022/3/10 16:28
     */
   public function getFreeCar($data){
       $db_house_village_park_free=new HouseVillageParkFree();
       $where['village_id'] = $data['village_id'];
      //$where['park_sys_type'] = 'D3';
       if (!empty($data['park_type'])){
           $where['park_type'] = $data['park_type'];
       }
       if (!empty($data['free_park'])){
           $where['free_park|first_name|last_name'] = $data['free_park'];
       }
       $count =$db_house_village_park_free->getCount($where);
       $list =$db_house_village_park_free->getList($where,'*',$data['page'],$data['limit']);
       if (!empty($list)){
           $list=$list->toArray();
       }
       if (!empty($list)) {
           foreach ($list as &$v) {
               if (!empty($v['first_name'])) {
                   $v['free_name'] = $v['first_name'];
               } elseif (!empty($v['last_name'])) {
                   $v['free_name'] = $v['last_name'];
               } else {
                   $v['free_name'] = $v['free_park'];
               }
               $v['park_type'] =$v['park_type']>0? $this->park_type[$v['park_type']]:'--';
               $v['addTime'] =$v['addTime']>0?date('Y-m-d H:i:s',$v['addTime']):'--';
           }
       }
       $data1=[];
       $data1['list'] = $list;
       $data1['total_limit'] = $data['limit'];
       $data1['count'] = $count;
       return $data1;
   }


    /**
     * 添加黑名单
     * @author:zhubaodi
     * @date_time: 2022/3/10 16:00
     */
    public function addBlackCar($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_house_village_park_black=new HouseVillageParkBlack();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $data1['user_name'] = $data['user_name'];
        $data1['phone'] = $data['phone'];
        $data1['car_number'] = $data['city_arr'] .$data['car_number'];
        $data1['village_id'] = $data['village_id'];
        $data1['park_sys_type'] = $village_park_config['park_sys_type'];
        $data1['addTime'] = time();
        $data1['updateTime'] = time();
        $data1['remark']= $data['remark'];//车牌类型
        $res =$db_house_village_park_black->addOne($data1);
        return $res;
    }

    /**
     * 添加黑名单
     * @author:zhubaodi
     * @date_time: 2022/3/10 16:00
     */
    public function editBlackCar($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_house_village_park_black=new HouseVillageParkBlack();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $data1['user_name'] = $data['user_name'];
        $data1['phone'] = $data['phone'];
        $data1['car_number'] = $data['city_arr'] .$data['car_number'];
        $data1['park_sys_type'] = $village_park_config['park_sys_type'];
        $data1['updateTime'] = time();
        $data1['remark']= $data['remark'];//车牌类型
        $res =$db_house_village_park_black->save_one(['id'=>$data['id']],$data1);
        return $res;
    }

    /**
     * 删除黑名单
     * @author:zhubaodi
     * @date_time: 2022/3/10 16:09
     */
    public function delBlackCar($black_id){
        $db_house_village_park_black=new HouseVillageParkBlack();
        $res=$db_house_village_park_black->del_one(['id'=>$black_id]);
        return $res;
    }

    /**
     * 查询黑名单列表
     * @author:zhubaodi
     * @date_time: 2022/3/10 16:28
     */
    public function getBlackCar($data){
        $db_house_village_park_black=new HouseVillageParkBlack();
        $where[] =['village_id','=',$data['village_id']];
       // $where['park_sys_type'] = 'D3';
        if (!empty($data['car_number'])){
            $where[] =['car_number','=',$data['car_number']];
        }
        if (!empty($data['user_name'])){
            $where[] =['user_name','like','%'.$data['user_name'].'%'];
        }
        $count =$db_house_village_park_black->getCount($where);
        $list =$db_house_village_park_black->getList($where,'*',$data['page'],$data['limit']);
        if (!empty($list)){
            $list=$list->toArray();
        }
        if (!empty($list)) {
            foreach ($list as &$v) {
                $v['addTime'] = date('Y-m-d H:i:s',$v['addTime']);
            }
        }
        $data1=[];
        $data1['list'] = $list;
        $data1['total_limit'] = $data['limit'];
        $data1['count'] = $count;
        return $data1;
    }

    /**
     * 删除黑名单
     * @author:zhubaodi
     * @date_time: 2022/3/10 16:09
     */
    public function getBlackCarInfo($data){
        $db_house_village_park_black=new HouseVillageParkBlack();
        $res=$db_house_village_park_black->getFind(['id'=>$data['black_id']]);
        if (!empty($res)){
            $res['province']=mb_substr($res['car_number'],0,1);
            $res['car_number']=mb_substr($res['car_number'],1);
        }
        return $res;
    }



    /**
     * 查询通道详情
     * @author:zhubaodi
     * @date_time: 2022/3/11 10:55
     */
    public function getPassageInfo($data){
        $db_park_passage=new ParkPassage();
        $db_house_village_parking_garage=new HouseVillageParkingGarage();
        $db_house_village_public_area=new HouseVillagePublicArea();
        $where['village_id']=$data['village_id'];
        $where['id']=$data['id'];
        $list=$db_park_passage->getFind($where);
        $area_name=[];
        if ($list['area_type']==2){
            $area_name= $db_house_village_parking_garage->getOne(['garage_id'=>$list['passage_area'],'status'=>1],'garage_num');

        } elseif ($list['area_type']==1){
            $area_name=$db_house_village_public_area->getOne(['public_area_id'=>$list['passage_area'],'status'=>1],'public_area_name');
        }
        if (empty($area_name)){
            $list['passage_area']='';
        }
        return $list;
    }


    /**
     * 查询通道列表
     * @author:zhubaodi
     * @date_time: 2022/3/11 10:55
     */
    public function getPassageList($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_park_passage=new ParkPassage();
        $db_house_village_parking_garage=new HouseVillageParkingGarage();
        $db_house_village_public_area=new HouseVillagePublicArea();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $where['village_id']=$data['village_id'];
        $where['park_sys_type']=$village_park_config['park_sys_type'];
        if (!empty($data['garage_id'])){
            $where['area_type']=2;
            $where['passage_area']=$data['garage_id'];
        }
        $count=$db_park_passage->getCount($where);
        $list=$db_park_passage->getLists($where,'*',$data['page'],$data['limit']);
        if (!empty($list)){
            $list=$list->toArray();
        }
       //  print_r([$list,$where]);die;
        if (!empty($list)){
            foreach ($list as &$v){
                if ($v['passage_direction']==1){
                    $v['passage_direction_txt']='入口';
                }elseif($v['passage_direction']==2){
                    $v['passage_direction_txt']='出入口';
                }else{
                    $v['passage_direction_txt']='出口';
                }
                if ($v['area_type']==2){
                   $area_name= $db_house_village_parking_garage->getOne(['garage_id'=>$v['passage_area']],'garage_num');
                    $v['area_name']=$area_name['garage_num'];
                } elseif ($v['area_type']==1){
                    $area_name=$db_house_village_public_area->getOne(['public_area_id'=>$v['passage_area']],'public_area_name');
                    $v['area_name']=$area_name['public_area_name'];
                }else{
                    $v['area_name']='';
                }
                if ($v['status']==1){
                    $v['status_txt']='开启';
                }else{
                    $v['status_txt']='关闭';
                }
            }
        }
        $data1=[];
        $data1['list'] = $list;
        $data1['total_limit'] = $data['limit'];
        $data1['count'] = $count;
        return $data1;
    }

    public function getQrcodePassage($data){
        $db_park_passage=new ParkPassage();
        $passage_info=$db_park_passage->getFind(['id'=>$data['passage_id']]);
        if (empty($passage_info)){
            throw new \think\Exception("通道信息不存在");
        }
        //二维码
        $qrcode_url = get_base_url(). 'pages/village/smartPark/parkingFeetwo';
        $qrcode_url1 = get_base_url(). 'pages/parkingLot/pages/registerCar?isRegisterCar=0&village_id='.$data['village_id'];
        if ($passage_info['passage_direction']==1){
            $spread=3;
        }else{
            $spread=2;
        }
        if ($passage_info['park_sys_type']=='D3'&&$passage_info['passage_direction']==1){
            $qrcode_key=$qrcode_url1.'&channel_id='.$passage_info['channel_number'];
        }else{
            $qrcode_key=$qrcode_url.'?channel_id='.$passage_info['channel_number'].'&spread='.$spread.'&village_id='.$data['village_id'];
        }
        $nowtime=time();
        // 创建目录
        $filename =rtrim($_SERVER['DOCUMENT_ROOT'],'/').'/upload/parkPassage/'.date('Ymd').'/qrcode_'.$data['passage_id'].'_'.$nowtime.'.png';
        $dirName = dirname($filename);
        if(!file_exists($dirName)){
            mkdir($dirName,0777,true);
        }
        if(!file_exists($filename)){
            $QRcode = new \QRcode();
            $errorCorrectionLevel = 'L';  //容错级别
            $matrixPointSize = 5;      //生成图片大小
            $QRcode::png($qrcode_key,$filename,$errorCorrectionLevel,$matrixPointSize,2);
        }
        $filename1 ='/upload/parkPassage/'.date('Ymd').'/qrcode_'.$data['passage_id'].'_'.$nowtime.'.png';
        $data =  cfg('site_url').$filename1;
        return ['qrcode'=>$data];
    }


    public function getQrcodeSpread($data){

        //二维码
        $qrcode_url = get_base_url(). 'pages/village/smartPark/parkingFeetwo';
        $qrcode_key=$qrcode_url.'?channel_id=1&spread=1&village_id='.$data['village_id'];
        $nowtime=time();
        // 创建目录
        $filename =rtrim($_SERVER['DOCUMENT_ROOT'],'/').'/upload/parkPassageSpread/'.date('Ymd').'/qrcode_'.$data['village_id'].'_'.$nowtime.'.png';
        $dirName = dirname($filename);
        if(!file_exists($dirName)){
            mkdir($dirName,0777,true);
        }
        if(!file_exists($filename)){
            $QRcode = new \QRcode();
            $errorCorrectionLevel = 'L';  //容错级别
            $matrixPointSize = 5;      //生成图片大小
            $QRcode::png($qrcode_key,$filename,$errorCorrectionLevel,$matrixPointSize,2);
        }
        $filename1 ='/upload/parkPassageSpread/'.date('Ymd').'/qrcode_'.$data['village_id'].'_'.$nowtime.'.png';
        $data =  cfg('site_url').$filename1;
        return ['qrcode'=>$data];
    }


    /**
     * 优惠券二维码
     * @author:zhubaodi
     * @date_time: 2022/3/21 9:47
     */
    public function getQrcodeCoupons($data){
        $db_park_passage=new ParkShopCoupons();
        $passage_info=$db_park_passage->getFind(['id'=>$data['coupons_id']]);
        if (empty($passage_info)){
            throw new \think\Exception("优惠券信息不存在");
        }
        //二维码
        $qrcode_url = get_base_url(). 'pages/village/smartPark/parkingFee';
        $qrcode_key=$qrcode_url.'?coupons_id='.$data['coupons_id'].'&status=1&village_id='.$data['village_id'];

        $nowtime=time();
        // 创建目录
        $filename =rtrim($_SERVER['DOCUMENT_ROOT'],'/').'/upload/parkShopCoupons/'.date('Ymd').'/qrcode_'.$data['coupons_id'].'_'.$nowtime.'.png';
        $dirName = dirname($filename);
        if(!file_exists($dirName)){
            mkdir($dirName,0777,true);
        }
        if(!file_exists($filename)){
            $QRcode = new \QRcode();
            $errorCorrectionLevel = 'L';  //容错级别
            $matrixPointSize = 5;      //生成图片大小
            $QRcode::png($qrcode_key,$filename,$errorCorrectionLevel,$matrixPointSize,2);
        }
        $filename1 ='/upload/parkShopCoupons/'.date('Ymd').'/qrcode_'.$data['coupons_id'].'_'.$nowtime.'.png';
        $data =  cfg('site_url').$filename1;
        return ['qrcode'=>$data];
    }

    /**
     * 店铺管理二维码
     * @author:zhubaodi
     * @date_time: 2022/3/21 9:46
     */
    public function getQrcodeShop($data){
        $db_park_passage=new ParkCouponsShop();
        $passage_info=$db_park_passage->getFind(['m_id'=>$data['m_id']]);
        if (empty($passage_info)){
            throw new \think\Exception("店铺信息不存在");
        }
        //二维码
        $qrcode_url = get_base_url(). 'pages/village/smartPark/shopCoupon';
        $qrcode_key=$qrcode_url.'?m_id='.$data['m_id'].'&village_id='.$data['village_id'];

        $nowtime=time();
        // 创建目录
        $filename =rtrim($_SERVER['DOCUMENT_ROOT'],'/').'/upload/parkCouponsShop/'.date('Ymd').'/qrcode_'.$data['m_id'].'_'.$nowtime.'.png';
        $dirName = dirname($filename);
        if(!file_exists($dirName)){
            mkdir($dirName,0777,true);
        }
        if(!file_exists($filename)){
            $QRcode = new \QRcode();
            $errorCorrectionLevel = 'L';  //容错级别
            $matrixPointSize = 5;      //生成图片大小
            $QRcode::png($qrcode_key,$filename,$errorCorrectionLevel,$matrixPointSize,2);
        }
        $filename1 ='/upload/parkCouponsShop/'.date('Ymd').'/qrcode_'.$data['m_id'].'_'.$nowtime.'.png';
        $data =  cfg('site_url').$filename1;
        return ['qrcode'=>$data];
    }

    public function shop_search($data){
        $db_park_coupons_shop=new ParkCouponsShop();
        $db_merchant_store=new MerchantStore();
        $where1=[
           /* ['village_id','=',$data['village_id']],*/
            ['status','<>',-1],
            ['type','=',1],
           /* ['m_name','=',$data['m_name']],*/
        ];
        $bind_m_id =$db_park_coupons_shop->getColumn($where1,'bind_m_id');
        if($bind_m_id){
            $where['store_id'] = $bind_m_id;
        }
        $where['status'] = 1;
        $list =$db_merchant_store->getStoreList($where,0,20,'store_id,mer_id,name,adress');
        return $list;
    }

    public function add_park_shop($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_park_coupons_shop=new ParkCouponsShop();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $where = [
            ['m_name','=', $data['m_name']],
            ['village_id','=', $data['village_id']],
            ['status','<>', -1],
            ];
      //  print_r($where);die;
        $info =$db_park_coupons_shop->getFind($where);
        if (!empty($info)) {
            throw new \think\Exception("店铺已存在");
        }
        $data1['village_id'] = $data['village_id'];
        $data1['m_name'] = $data['m_name'];
        $data1['bind_m_id'] = $data['bind_m_id'];
        $data1['type'] = $data['type'];
        $data1['remark'] = $data['remark'];
        $data1['add_time'] = time();
        $data1['park_sys_type'] = $village_park_config['park_sys_type'];
        $res = $db_park_coupons_shop->addOne($data1);
        $url = get_base_url().'pages/village/smartPark/shopCoupon?village_id='.$data['village_id'].'&m_id='.$res;
        $db_park_coupons_shop->save_one(['m_id'=>$res],['turn_url'=>$url]);
        return $res;
    }

    public function edit_park_shop($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_park_coupons_shop=new ParkCouponsShop();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $info =$db_park_coupons_shop->getFind(['m_id'=>$data['m_id']]);
        if (empty($info)) {
            throw new \think\Exception("店铺信息不存在");
        }
        $where = [
            ['m_name','=',$data['m_name']],
            ['village_id','=',$data['village_id']],
            ['m_id','<>',$data['m_id']],
            ['status','<>', -1],
            ];
        $info =$db_park_coupons_shop->getFind($where);
        if (!empty($info)) {
            throw new \think\Exception("店铺名称已存在");
        }
        $data1['village_id'] = $data['village_id'];
        $data1['m_name'] = $data['m_name'];
        $data1['bind_m_id'] = $data['bind_m_id'];
        $data1['type'] = $data['type'];
        $data1['remark'] = $data['remark'];
        $data1['park_sys_type'] = $village_park_config['park_sys_type'];
        $res = $db_park_coupons_shop->save_one(['m_id'=>$data['m_id']],$data1);
        return $res;
    }

    public function del_park_shop($data){
        $db_park_coupons_shop=new ParkCouponsShop();
        $info =$db_park_coupons_shop->getFind(['m_id'=>$data['m_id']]);
        if (empty($info)) {
            throw new \think\Exception("店铺信息不存在");
        }
        $res = $db_park_coupons_shop->save_one(['m_id'=>$data['m_id']],['status'=> -1]);
        return $res;
    }

    public function getParkShopList($data){
        $db_park_coupons_shop=new ParkCouponsShop();
        if (!empty($data['m_name'])){
            $where[]=['m_name','like','%'.$data['m_name'].'%'];
        }
        if (!empty($data['date'])&&count($data['date'])>0){
            if (!empty($data['date'][0])){
                $where[] = ['add_time','>=',strtotime($data['date'][0].' 00:00:00')];
            }
            if (!empty($data['date'][1])){
                $where[] = ['add_time','<=',strtotime($data['date'][1].' 23:59:59')];
            }

        }
        $where[]=['village_id','=',$data['village_id']];
        $where[]=['status','=',0];
        $list=$db_park_coupons_shop->getLists($where,'*',$data['page'],$data['limit']);
        $count=$db_park_coupons_shop->getCount($where);
        $data1=[];
        $data1['list'] = $list;
        $data1['total_limit'] = $data['limit'];
        $data1['count'] = $count;
        return $data1;
    }

    public function getParkShopInfo($data){
        $db_park_coupons_shop=new ParkCouponsShop();
        $where[]=['village_id','=',$data['village_id']];
        $where[]=['m_id','=',$data['m_id']];
        $info=$db_park_coupons_shop->getFind($where);
        return $info;
    }

    /**
     * 添加优惠券
     * @author:zhubaodi
     * @date_time: 2022/3/11 15:14
     */
    public function add_park_coupons($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_park_coupons=new ParkCoupons();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $where1=[
            ['c_title','=',$data['c_title']],
            ['status','<>',-1],
        ];
        $info =$db_park_coupons->getFind($where1);
        if ($info) {
            throw new \think\Exception("优惠券已存在");
        }
        $data1['village_id'] = $data['village_id'];
        $data1['park_sys_type'] = $village_park_config['park_sys_type'];
        $data1['c_title'] = $data['c_title'];
        $data1['c_price'] = $data['c_price'];
        $data1['c_free_price'] = $data['c_free_price'];
        $data1['status'] = $data['status'];
        $data1['remark'] = $data['remark'];
        $data1['add_time']=time();
        $res=$db_park_coupons->addOne($data1);
        return $res;
    }

    /**
     * 编辑优惠券
     * @author:zhubaodi
     * @date_time: 2022/3/11 15:14
     */
    public function edit_park_coupons($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_park_coupons=new ParkCoupons();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $where1=[
            ['c_title','=',$data['c_title']],
            ['status','<>',-1],
            ['c_id','<>',$data['c_id']],
        ];
        $info =$db_park_coupons->getFind($where1);
        if ($info) {
            throw new \think\Exception("优惠券已存在");
        }
        $data1['village_id'] = $data['village_id'];
        $data1['park_sys_type'] = $village_park_config['park_sys_type'];
        $data1['c_title'] = $data['c_title'];
        $data1['c_price'] = $data['c_price'];
        $data1['c_free_price'] = $data['c_free_price'];
        $data1['status'] = $data['status'];
        $data1['remark'] = $data['remark'];
        $data1['add_time']=time();
        $res=$db_park_coupons->save_one(['c_id'=>$data['c_id']],$data1);
        return $res;
    }

    /**
     * 删除优惠券
     * @author:zhubaodi
     * @date_time: 2022/3/11 15:14
     */
    public function del_park_coupons($data){
        $db_park_coupons=new ParkCoupons();
        $info =$db_park_coupons->getFind(['c_id'=>$data['c_id']]);
        if (empty($info)) {
            throw new \think\Exception("优惠券不存在");
        }
        $res=$db_park_coupons->save_one(['c_id'=>$data['c_id']],['status'=> -1]);
        return $res;
    }

    /**
     * 查询优惠券详情
     * @author:zhubaodi
     * @date_time: 2022/3/11 15:14
     */
    public function get_park_coupons_info($data){
        $db_park_coupons=new ParkCoupons();
        $info =$db_park_coupons->getFind(['c_id'=>$data['c_id']]);
        return $info;
    }

    public function getParkCouponsList($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_park_coupons=new ParkCoupons();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        if (!empty($data['c_title'])){
            $where[]=['c_title','=',$data['c_title']];
        }
        if (!empty($data['date'])&&count($data['date'])>0){
            $date=$data['date'];
            if (!empty($date[0])){
                $where[] = ['add_time','>=',strtotime($date[0].' 00:00:00')];
            }
            if (!empty($date[1])){
                $where[] = ['add_time','<=',strtotime($date[1].' 23:59:59')];
            }

        }
        $where[]=['status','<>',-1];
        $where[]=['village_id','=',$data['village_id']];
        $list=$db_park_coupons->getLists($where,'*',$data['page'],$data['limit']);
        if (!empty($list)){
            $list=$list->toArray();
        }
        if (!empty($list)){
            foreach ($list as &$v){
                if ($v['status']==1){
                    $v['status_txt']='禁用';
                }elseif($v['status']==0){
                    $v['status_txt']='开启';
                }
                $v['add_time']=date('Y-m-d H:i:s',$v['add_time']);
            }
        }
        $count=$db_park_coupons->getCount($where);
        $data1=[];
        $data1['list'] = $list;
        $data1['total_limit'] = $data['limit'];
        $data1['count'] = $count;
        return $data1;
    }

    public function getParkCouponsLists($data){
        $db_park_coupons=new ParkCoupons();
        if (!empty($data['c_title'])){
            $where[]=['c_title','=',$data['c_title']];
        }
        if (!empty($data['date'])&&count($data['date'])>0){
            $date=$data['date'];
            if (!empty($date[0])){
                $where[] = ['add_time','>=',strtotime($date[0].' 00:00:00')];
            }
            if (!empty($date[1])){
                $where[] = ['add_time','<=',strtotime($date[1].' 23:59:59')];
            }

        }
        $where[]=['status','=',0];
        $where[]=['village_id','=',$data['village_id']];
        $list=$db_park_coupons->getLists($where,'*');
        if (!empty($list)){
            $list=$list->toArray();
        }
        if (!empty($list)){
           foreach ($list as &$v){
               if ($v['status']==1){
                   $v['status_txt']='禁用';
               }elseif($v['status']==0){
                   $v['status_txt']='开启';
               }
               $v['add_time']=date('Y-m-d H:i:s',$v['add_time']);
           }
        }
        $data1=[];
        $data1['list'] = $list;
        return $data1;
    }

    public function add_park_shop_coupons($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_park_shop_coupons=new ParkShopCoupons();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $where['village_id']= $data['village_id'];
        $where['cid']= $data['cid'];
        $where['mid']= $data['mid'];
        $where['status']= $data['status'];
        $info =$db_park_shop_coupons->getFind($where);
        $data['park_sys_type']=$village_park_config['park_sys_type'];
        if($info){
            $data['residue_num'] = $info['residue_num']+$data['num'];
            $data['num'] = $info['num']+$data['num'];
            if(!$info['random_code']){
                $data['random_code'] = md5(time().rand(11111,99999));
            }
            if($data['status'] == 1){//静态码
                $url = get_base_url().'pages/village/smartPark/parkingFee?coupons_id='.$info['id'].'&status='.$data['status'];
                $this->create_code($info['id'],$url);
            }
            $res = $db_park_shop_coupons->save_one(['id'=>$info['id']],$data);
            return $res;
        }else{
            $data['residue_num'] = $data['num'];
            $data['add_time'] = time();
            $data['random_code'] = md5(time().rand(11111,99999));
            $res = $db_park_shop_coupons->addOne($data);
            if($data['status'] == 1){//静态码
                $url = get_base_url().'pages/village/smartPark/parkingFee?coupons_id='.$res.'&status='.$data['status'].'&village_id='.$data['village_id'];
                $this->create_code($res,$url);
            }
            return $res;
        }
    }

    public function getShopCouponsList($data){
       $db_park_shop_coupons=new ParkShopCoupons();
        $where['mc.village_id']= $data['village_id'];
        $where['mc.mid']= $data['m_id'];
        $count =$db_park_shop_coupons->getCounts($where);
        $list =$db_park_shop_coupons->getListss($where,'mc.*,c.c_title',$data['page'],$data['limit']);
        $data1=[];
        $data1['list'] = $list;
        $data1['total_limit'] = $data['limit'];
        $data1['count'] = $count;
        return $data1;
    }

    //生成二维码
    public function create_code($code_no,$url)
    {
        // 创建目录
        $filename =rtrim($_SERVER['DOCUMENT_ROOT'],'/').'/static/qrcode/park_qrcode/'.$code_no.'.png';
        $filename1 ='/static/qrcode/park_qrcode/'.$code_no.'.png';
        $dirName = dirname($filename);
        if(!file_exists($dirName)){
            mkdir($dirName,0777,true);
        }
        if(!file_exists($filename)){
            $QRcode = new \QRcode();
            $errorCorrectionLevel = 'L';  //容错级别
            $matrixPointSize = 5;      //生成图片大小
            $QRcode::png($url,$filename,$errorCorrectionLevel,$matrixPointSize,2);
        }
        $data =  cfg('site_url').$filename1;
        return $data;
    }

    /**
     * 优惠券购买记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getPayCouponsList($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_park_shop_coupons=new ParkShopCoupons();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $where = [];
        if (!empty($data['title'])) {
            if ($data['param']=='m_name'){
                $where[] = ['m.'.$data['param'],'like', '%' . trim($data['title']) . '%'];
            }else{
                $where[] = ['c.'.$data['param'],'like', '%' . trim($data['title']) . '%'];
            }

        }
        if (!empty($data['date'])&&count($data['date'])>0){
            if (!empty($data['date'][0])){
                $where[] = ['mc.add_time','>=',strtotime($data['date'][0].' 00:00:00')];
            }
            if (!empty($data['date'][1])){
                $where[] = ['mc.add_time','<=',strtotime($data['date'][1].' 23:59:59')];
            }

        }
        $where[] =['mc.village_id','=',$data['village_id']];
        $where[] = ['mc.status','<>',-1];
        $count =$db_park_shop_coupons->getCounts($where);
        $list =$db_park_shop_coupons->getListss($where,'mc.*,c.c_title,m.m_name',$data['page'],$data['limit']);
        foreach ($list as &$val){
            if($val['add_time']){
                $val['add_time'] = date('Y-m-d H:i:s',$val['add_time']);
            }else{
                $val['add_time'] = '--';
            }
        }
        $map['village_id'] = $data['village_id'];
        $total_pay_num = $db_park_shop_coupons->sum($map,'num');
        $total_receivable_money = $db_park_shop_coupons->sum($map,'receivable_money');
        $total_paid_money = $db_park_shop_coupons->sum($map,'paid_money');
        $data1=[];
        $data1['list'] = $list;
        $data1['total_limit'] = $data['limit'];
        $data1['count'] = $count;
        $data1['record'] = [
            'total_pay_num'=>$total_pay_num,
            'total_receivable_money'=>$total_receivable_money,
            'total_paid_money'=>$total_paid_money,
        ];
        return $data1;
    }

    /**
     * 优惠券领取记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getReceiveCouponsList($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_house_village_park_coupon=new HouseVillageParkCoupon();
        $db_user=new User();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $where = [];
        $where[] =['mc.village_id','=',$data['village_id']];
        $where[] = ['mc.coupons_id','=',$data['coupons_id']];
       //  $where[] = ['c.accessType','=',2];
        $count =$db_house_village_park_coupon->getCounts($where);
        $list =$db_house_village_park_coupon->getListss($where,'mc.*,cr.accessTime as in_accessTime,c.user_name,c.pay_time,c.trade_no,c.channel_name,c.accessTime',$data['page'],$data['limit']);
        foreach ($list as &$val){
            if (!empty($val['user_id'])){
                $user_info=$db_user->getOne(['uid'=>$val['user_id']],'nickname');
                if (!empty($user_info)){
                    $val['user_name']= $user_info['nickname'];
                }
            }
            if($val['add_time']){
                $val['add_time'] = date('Y-m-d H:i:s',$val['add_time']);
            }else{
                $val['add_time'] = '--';
            }
            if($val['in_accessTime']){
                $val['in_accessTime'] = date('Y-m-d H:i:s',$val['in_accessTime']);
            }else{
                $val['in_accessTime'] = '--';
            }
            if($val['accessTime']){
                $val['accessTime'] = date('Y-m-d H:i:s',$val['accessTime']);
            }else{
                $val['accessTime'] = '--';
            }
            if($val['pay_time']){
                $val['pay_time'] = date('Y-m-d H:i:s',$val['pay_time']);
            }else{
                $val['pay_time'] = '--';
            }
        }
        $data1=[];
        $data1['list'] = $list;
        $data1['total_limit'] = $data['limit'];
        $data1['count'] = $count;
        return $data1;
    }

    /**
     * 在场车辆记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getInParkList($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_house_village_car_access_record=new HouseVillageCarAccessRecord();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $where = [];
        $where[] = ['park_id','=',$data['village_id']];
        $where[] = ['park_sys_type','=',$village_park_config['park_sys_type']] ;
        $where[] = ['accessType','=',1];
        $where[] = ['is_out','=',0];
        $where[] = ['del_time','<',1];
        if (!empty($data['date'])&&count($data['date'])>0){
            if (!empty($data['date'][0])){
                $where[] = ['accessTime','>=',strtotime($data['date'][0].' 00:00:00')];
            }
            if (!empty($data['date'][1])){
                $where[] = ['accessTime','<=',strtotime($data['date'][1].' 23:59:59')];
            }
        }
        if (!empty($data['param'])&&!empty($data['value'])){
            if ($data['param']==1){
                $where[] = ['user_name','like','%'.$data['value'].'%'];
            }elseif($data['param']==2){
                $where[] = ['user_phone','like','%'.$data['value'].'%'];

            }elseif($data['param']==3){
                $where[] = ['car_number','=',$data['value']];

            }
        }
        $count =$db_house_village_car_access_record->getCount($where);
        $list =$db_house_village_car_access_record->get_list($where,'record_id,user_name,user_phone,car_number,accessTime,park_name,channel_id',$data['page'],$data['limit']);
        foreach ($list as &$val){
            $val['car_type']='汽车';
            if($val['accessTime']){
                $val['accessTime'] = date('Y-m-d H:i:s',$val['accessTime']);
            }else{
                $val['accessTime'] = '--';
            }

        }
        $data1=[];
        $data1['list'] = $list;
        $data1['total_limit'] = $data['limit'];
        $data1['count'] = $count;
        return $data1;
    }

    public function getCarInParkInfo($data){
        $db_house_village_car_access_record=new HouseVillageCarAccessRecord();
        $where = [];
        $where[] = ['record_id','=',$data['record_id']];
        $where[] = ['park_id','=',$data['village_id']];
        $info =$db_house_village_car_access_record->getOne($where);
        if (!empty($info)){
            $info['accessTime']=date('Y-m-d',$info['accessTime']);
            if (!empty($info['accessImage'])){
                $info['in_accessImage']=cfg('site_url').'/v20/public'.$info['accessImage'];
            }elseif (empty($info['accessImage'])&&empty($info['accessBigImage'])){
                $info['in_accessImage']=cfg('site_url').'/static/images/house/park/park.png';
            }
            if (!empty($info['accessBigImage'])){
                $info['in_accessBigImage']=cfg('site_url').'/v20/public'.$info['accessBigImage'];
            }

        }
        return $info;
    }

    public function getOutParkInfo($data){
        $db_house_village_car_access_record=new HouseVillageCarAccessRecord();
        $where = [];
        $where[] = ['record_id','=',$data['record_id']];
        $where[] = ['park_id','=',$data['village_id']];
        $info =$db_house_village_car_access_record->getOne($where);
        if (!empty($info)){
            $info['accessTime']=date('Y-m-d H:i:s',$info['accessTime']);
        }
        return $info;
    }

    public function editOutParkInfo($data){
        $db_house_village_car_access_record=new HouseVillageCarAccessRecord();
        $where = [];
        $where[] = ['record_id','=',$data['record_id']];
        $where[] = ['park_id','=',$data['village_id']];
        $info =$db_house_village_car_access_record->getOne($where);
        if (empty($info)){
            throw new Exception('出场纪录不存在');
        }
        $db_house_village_car_access_record->saveOne($where,['label_id'=>$data['label_id']]);
        return $info;
    }

    public function editInParkInfo($data){
        $db_house_village_car_access_record=new HouseVillageCarAccessRecord();
        $where = [];
        $where[] = ['record_id','=',$data['record_id']];
        $where[] = ['park_id','=',$data['village_id']];
        $info =$db_house_village_car_access_record->getOne($where);
        if (empty($info)){
            throw new \think\Exception("入场信息不存在");
        }
        if (!empty($data['accessTime'])){
            $data['accessTime']=strtotime($data['accessTime']);
        }else{
            $data['accessTime']=$info['accessTime'];
        }
        $data_park=[
            'car_number'=>$data['car_number'],
            'user_phone'=>$data['user_phone'],
            'accessTime'=>$data['accessTime'],
        ];
       $res= $db_house_village_car_access_record->saveOne($where,$data_park);
        return $res;
    }
    /**
     * 月租车进出记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getMonthParkList($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_house_village_car_access_record=new HouseVillageCarAccessRecord();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $where = [];
        $where[] = ['park_id','=',$data['village_id']];
        $where[] = ['park_sys_type','=',$village_park_config['park_sys_type']] ;
        $where[] = ['accessMode','=',5];
        $where[]=['accessType','=',1];
        $where[] = ['del_time','<',1];
        if (!empty($data['date'])&&count($data['date'])>0){
            if (!empty($data['date'][0])){
                $where[] = ['accessTime','>=',strtotime($data['date'][0].' 00:00:00')];
            }
            if (!empty($data['date'][1])){
                $where[] = ['accessTime','<=',strtotime($data['date'][1].' 23:59:59')];
            }
        }
        if (!empty($data['param'])&&!empty($data['value'])){
            if ($data['param']==1){
                $where[] = ['user_name','like','%'.$data['value'].'%'];
            }elseif($data['param']==2){
                $where[] = ['user_phone','like','%'.$data['value'].'%'];

            }elseif($data['param']==3){
                $where[] = ['car_number','=',$data['value']];

            }
        }
        $count =$db_house_village_car_access_record->getCount($where);
        $list =$db_house_village_car_access_record->get_list($where,'park_time,order_id,park_name,accessType,accessImage,accessBigImage,record_id,accessMode,user_name,user_phone,car_number,accessTime,channel_id,channel_name',$data['page'],$data['limit']);
        foreach ($list as &$val){
            $out_info=[];
            if (!empty($val['order_id'])){
                $out_info_obj=$db_house_village_car_access_record->getOne(['order_id'=>$val['order_id'],'accessType'=>2],'park_time,order_id,accessType,record_id,accessMode,user_name,user_phone,car_number,accessTime,channel_id,channel_name');
                if($out_info_obj && !$out_info_obj->isEmpty()){
                    $out_info=$out_info_obj->toArray();
                }
            }
            if($out_info){
                $val['park_time']=$out_info['park_time']>0?$out_info['park_time']:$val['park_time'];
            }
            $val['accessType'] =$val['accessType']==1?'进场':'出场';
            if($val['accessTime']>1){
                $val['in_accessTime'] = date('Y-m-d H:i:s',$val['accessTime']);
            }else{
                $val['in_accessTime'] = '--';
            }
            if($out_info && $out_info['accessTime']>1){
                $val['out_accessTime'] = date('Y-m-d H:i:s',$out_info['accessTime']);
            }else{
                $val['out_accessTime'] = '--';
            }
            if(!empty($out_info && $out_info['channel_name'])){
                $val['out_channel_name'] = $out_info['channel_name'];
            }else{
                $val['out_channel_name'] = ' ';
            }
            if(!empty($val['channel_name'])){
                $val['in_channel_name'] = $val['channel_name'];
            }else{
                $val['in_channel_name'] = ' ';
            }

            if (!empty($val['park_time'])){
                $hours=intval($val['park_time']/3600);
                $minter=ceil(($val['park_time']-$hours*3600)/60);
                if ($val['park_time']>=3600){
                    $val['park_time']=$hours.'小时'.$minter.'分钟';
                }else{
                    $val['park_time']=$minter.'分钟';
                }

            }
        }
        $data1=[];
        $data1['list'] = $list;
        $data1['total_limit'] = $data['limit'];
        $data1['count'] = $count;
        return $data1;
    }

    public function getMonthParkInfo($data){
        $db_house_village_car_access_record=new HouseVillageCarAccessRecord();
        $where = [];
        $where[] = ['record_id','=',$data['record_id']];
        $where[] = ['park_id','=',$data['village_id']];
        $info =$db_house_village_car_access_record->getOne($where);
        if (!empty($info)){
            $where_data=[];
            $where_data['order_id']=$info['order_id'];
            if ($info['accessType']==1){
                $where_data['accessType']=2;
                $info1 =$db_house_village_car_access_record->getOne($where_data);
                if (!empty($info1)){
                    $info['out_accessTime']=date('Y-m-d H:i:s',$info1['accessTime']);
                    $info['out_channel_name']=$info1['channel_name'];
                    $info['out_accessImage']=$info1['accessImage'];
                    $info['out_accessBigImage']=$info1['accessBigImage'];
                    if (!empty($info['out_accessBigImage'])){
                        $info['out_accessBigImage']=cfg('site_url').'/v20/public'.$info['out_accessBigImage'];
                    }
                    if (!empty($info['out_accessImage'])){
                        $info['out_accessImage']=cfg('site_url').'/v20/public'.$info['out_accessImage'];
                    }

                 }else{
                    $info['out_accessTime']='--';
                    $info['out_channel_name']='--';
                    $info['out_accessImage']=cfg('site_url').'/static/images/house/park/park.png';
                    $info['out_accessBigImage']=cfg('site_url').'/static/images/house/park/park.png';
                }

                if($info['accessTime']>1){
                    $info['in_accessTime'] = date('Y-m-d H:i:s',$info['accessTime']);
                }else{
                    $info['in_accessTime'] = '--';
                }
                if(!empty($info['channel_name'])){
                    $info['in_channel_name'] = $info['channel_name'];
                }else{
                    $info['in_channel_name'] = ' ';
                }
                if(!empty($info['accessImage'])){
                    $info['in_accessImage'] = cfg('site_url').'/v20/public'.$info['accessImage'];
                }else{
                    $info['in_accessImage'] = cfg('site_url').'/static/images/house/park/park.png';
                }
                if(!empty($info['accessBigImage'])){
                    $info['in_accessBigImage'] = cfg('site_url').'/v20/public'.$info['accessBigImage'];
                }else{
                    $info['in_accessBigImage'] = cfg('site_url').'/static/images/house/park/park.png';
                }
            }else{
                $where_data['accessType']=1;
                $info1 =$db_house_village_car_access_record->getOne($where_data);
                if (!empty($info1)){
                    $info['in_accessTime']=date('Y-m-d H:i:s',$info1['accessTime']);
                    $info['in_channel_name']=$info1['channel_name'];
                    $info['in_accessImage']=cfg('site_url').'/v20/public'.$info1['accessImage'];
                    $info['in_accessBigImage']=cfg('site_url').'/v20/public'.$info1['accessBigImage'];
                 }else{
                    $info['in_accessTime']='--';
                    $info['in_channel_name']='--';
                    $info['in_accessImage']=cfg('site_url').'/static/images/house/park/park.png';
                    $info['in_accessBigImage']=cfg('site_url').'/static/images/house/park/park.png';
                }
                if($info['accessTime']>1){
                    $info['out_accessTime'] = date('Y-m-d H:i:s',$info['accessTime']);
                }else{
                    $info['out_accessTime'] = '--';
                }
                if(!empty($info['channel_name'])){
                    $info['out_channel_name'] = $info['channel_name'];
                }else{
                    $info['out_channel_name'] = ' ';
                }
                if(!empty($info['accessImage'])){
                    $info['out_accessImage'] = cfg('site_url').'/v20/public'.$info['accessImage'];
                }else{
                    $info['out_accessImage'] = cfg('site_url').'/static/images/house/park/park.png';
                }
                if(!empty($info['accessBigImage'])){
                    $info['out_accessBigImage'] = cfg('site_url').'/v20/public'.$info['accessBigImage'];
                }else{
                    $info['out_accessBigImage'] = cfg('site_url').'/static/images/house/park/park.png';
                }
            }

        }
        return $info;
    }

    /**
     * 临时车进出记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getTempParkList($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_house_village_car_access_record=new HouseVillageCarAccessRecord();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $where = [];
        $where[] = ['park_id','=',$data['village_id']];
        $where[] = ['park_sys_type','=',$village_park_config['park_sys_type']] ;
        $where[] = ['accessMode','in',[3,4,6,9,7]];
        $where[]=['accessType','=',1];
        $where[]=['del_time','<',1];
        if (!empty($data['date'])&&count($data['date'])>0){
            if (!empty($data['date'][0])){
                $where[] = ['accessTime','>=',strtotime($data['date'][0].' 00:00:00')];
            }
            if (!empty($data['date'][1])){
                $where[] = ['accessTime','<=',strtotime($data['date'][1].' 23:59:59')];
            }
        }
        if (!empty($data['param'])&&!empty($data['value'])){
            if ($data['param']==1){
                $where[] = ['user_name','like','%'.$data['value'].'%'];
            }elseif($data['param']==2){
                $where[] = ['user_phone','like','%'.$data['value'].'%'];

            }elseif($data['param']==3){
                $where[] = ['car_number','=',$data['value']];
            }
        }
        if(isset($data['place_value'])&&!empty($data['place_value'])){
            if($data['place_type']==2){
                $where[] = ['channel_name','like','%'.$data['place_value'].'%'];
            }else{
                $where[] = ['park_name','like','%'.$data['place_value'].'%'];
            }
        }
        $count =$db_house_village_car_access_record->getCount($where);
        $whereArr=$where;
        foreach ($whereArr as $kk=>$wvv){
            if($wvv['0']=='accessType'){
                $whereArr[$kk]['2']=2;
            }
        }
        $whereArr[]=['order_id','<>',''];
        $allTotalMoney=$db_house_village_car_access_record->getSum($whereArr,'total');
        if($allTotalMoney>0){
            $allTotalMoney=round($allTotalMoney,2);
        }else{
            $allTotalMoney=0.00;
        }
        $list =$db_house_village_car_access_record->get_list($where,'record_id,park_name,park_time,order_id,total,accessType,accessImage,accessBigImage,record_id,accessMode,user_name,user_phone,car_number,accessTime,channel_id,channel_name',$data['page'],$data['limit']);
        foreach ($list as &$val){
            $val['accessType'] =$val['accessType']==1?'进场':'出场';
            $out_info=array();
            if (!empty($val['order_id'])){
                $out_info_obj=$db_house_village_car_access_record->getOne(['order_id'=>$val['order_id'],'accessType'=>2],'total,park_time,order_id,accessType,record_id,accessMode,user_name,user_phone,car_number,accessTime,channel_id,channel_name');
                if($out_info_obj && !$out_info_obj->isEmpty()){
                    $out_info=$out_info_obj->toArray();
                }
            }
            if($out_info){
                $val['park_time']=$out_info['park_time'];
                $val['total']=$out_info['total'];
            }
            if($val['accessTime']>1){
                $val['in_accessTime'] = date('Y-m-d H:i:s',$val['accessTime']);
            }else{
                $val['in_accessTime'] = '--';
            }
            if($out_info && $out_info['accessTime']>1){
                $val['out_accessTime'] = date('Y-m-d H:i:s',$out_info['accessTime']);
            }else{
                $val['out_accessTime'] = '--';
            }
            if($out_info && !empty($out_info['channel_name'])){
                $val['out_channel_name'] = $out_info['channel_name'];
            }else{
                $val['out_channel_name'] = ' ';
            }
            if(!empty($val['channel_name'])){
                $val['in_channel_name'] = $val['channel_name'];
            }else{
                $val['in_channel_name'] = ' ';
            }
            if (!empty($val['park_time'])){
                $hours=intval($val['park_time']/3600);
                $minter=ceil(($val['park_time']-$hours*3600)/60);
                if ($val['park_time']>=3600){
                    $val['park_time']=$hours.'小时'.$minter.'分钟';
                }else{
                    $val['park_time']=$minter.'分钟';
                }

            }

        }
        $data1=[];
        $data1['list'] = $list;
        $data1['total_limit'] = $data['limit'];
        $data1['count'] = $count;
        $data1['all_total_money'] = $allTotalMoney;

        return $data1;
    }

    public function getTempParkInfo($data){
        $db_house_village_car_access_record=new HouseVillageCarAccessRecord();
        $where = [];
        $where[] = ['record_id','=',$data['record_id']];
        $where[] = ['park_id','=',$data['village_id']];
        $info =$db_house_village_car_access_record->getOne($where);
        if (!empty($info)){
            $where_data=[];
            $where_data['order_id']=$info['order_id'];
            if ($info['accessType']==1){
                $where_data['accessType']=2;
                $info1 =$db_house_village_car_access_record->getOne($where_data);
                if (!empty($info1)){
                    $info['out_accessTime']=date('Y-m-d H:i:s',$info1['accessTime']);
                    $info['out_channel_name']=$info1['channel_name'];
                    $info['out_accessImage']=cfg('site_url').'/v20/public'.$info1['accessImage'];
                    $info['out_accessBigImage']=cfg('site_url').'/v20/public'.$info1['accessBigImage'];
                }else{
                    $info['out_accessTime']='--';
                    $info['out_channel_name']='--';
                    $info['out_accessImage']=cfg('site_url').'/static/images/house/park/park.png';
                    $info['out_accessBigImage']=cfg('site_url').'/static/images/house/park/park.png';
                }
                if($info['accessTime']>1){
                    $info['in_accessTime'] = date('Y-m-d H:i:s',$info['accessTime']);
                }else{
                    $info['in_accessTime'] = '--';
                }
                if(!empty($info['channel_name'])){
                    $info['in_channel_name'] = $info['channel_name'];
                }else{
                    $info['in_channel_name'] = ' ';
                }
                if(!empty($info['accessImage'])){
                    $info['in_accessImage'] = cfg('site_url').'/v20/public'.$info['accessImage'];
                }else{
                    $info['in_accessImage'] =cfg('site_url').'/static/images/house/park/park.png';
                }
                if(!empty($info['accessBigImage'])){
                    $info['in_accessBigImage'] = cfg('site_url').'/v20/public'.$info['accessBigImage'];
                }else{
                    $info['in_accessBigImage'] = cfg('site_url').'/static/images/house/park/park.png';
                }
            }else{
                $where_data['accessType']=1;
                $info1 =$db_house_village_car_access_record->getOne($where_data);
                if (!empty($info1)){
                    $info['in_accessTime']=date('Y-m-d H:i:s',$info1['accessTime']);
                    $info['in_channel_name']=$info1['channel_name'];
                    $info['in_accessImage']=cfg('site_url').'/v20/public'.$info1['accessImage'];
                    $info['in_accessBigImage']=cfg('site_url').'/v20/public'.$info1['accessBigImage'];
                }else{
                    $info['in_accessTime']='--';
                    $info['in_channel_name']='--';
                    $info['in_accessImage']=cfg('site_url').'/static/images/house/park/park.png';
                    $info['in_accessBigImage']=cfg('site_url').'/static/images/house/park/park.png';
                }
                if($info['accessTime']>1){
                    $info['out_accessTime'] = date('Y-m-d H:i:s',$info['accessTime']);
                }else{
                    $info['out_accessTime'] = '--';
                }
                if(!empty($info['channel_name'])){
                    $info['out_channel_name'] = $info['channel_name'];
                }else{
                    $info['out_channel_name'] = ' ';
                }
                if(!empty($info['accessImage'])){
                    $info['out_accessImage'] = cfg('site_url').'/v20/public'.$info['accessImage'];
                }else{
                    $info['out_accessImage'] =cfg('site_url').'/static/images/house/park/park.png';
                }
                if(!empty($info['accessBigImage'])){
                    $info['out_accessBigImage'] = cfg('site_url').'/v20/public'.$info['accessBigImage'];
                }else{
                    $info['out_accessBigImage'] = cfg('site_url').'/static/images/house/park/park.png';
                }
            }
            $info['accessTime']=date('Y-m-d H:i:s',$info['accessTime']);

        }
        return $info;
    }

    /**
     * 手动开闸记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getOpenGateList($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_house_village_car_access_record=new HouseVillageCarAccessRecord();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $where = [];
        $where[] = ['park_id','=',$data['village_id']];
        $where[] = ['park_sys_type','=',$village_park_config['park_sys_type']] ;
        $where[] = ['accessMode','=',7];
        $where[] = ['del_time','<',1];
       //  $where[]=['accessType','=',1];
        if (!empty($data['date'])&&count($data['date'])>0){
            if (!empty($data['date'][0])){
                $where[] = ['accessTime','>=',strtotime($data['date'][0].' 00:00:00')];
            }
            if (!empty($data['date'][1])){
                $where[] = ['accessTime','<=',strtotime($data['date'][1].' 23:59:59')];
            }
        }
        if (!empty($data['param'])&&!empty($data['value'])){
            if ($data['param']==1){
                $where[] = ['user_name','like','%'.$data['value'].'%'];
            }elseif($data['param']==2){
                $where[] = ['user_phone','like','%'.$data['value'].'%'];

            }elseif($data['param']==3){
                $where[] = ['car_number','=',$data['value']];

            }
        }
        $count =$db_house_village_car_access_record->getCount($where);
        $list =$db_house_village_car_access_record->get_list($where,'park_name,park_time,order_id,optname,total,accessType,accessImage,accessBigImage,record_id,accessMode,user_name,user_phone,car_number,accessTime,channel_id,channel_name as in_channel_name',$data['page'],$data['limit']);
        foreach ($list as &$val){
            $val['accessType'] =$val['accessType']==1?'进场':'出场';
            if($val['accessTime']){
                $val['accessTime'] = date('Y-m-d H:i:s',$val['accessTime']);
            }else{
                $val['accessTime'] = '--';
            }

        }
        $data1=[];
        $data1['list'] = $list;
        $data1['total_limit'] = $data['limit'];
        $data1['count'] = $count;
        return $data1;
    }

    /**
     * 不在场车辆记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getOutParkList($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_house_village_car_access_record=new HouseVillageCarAccessRecord();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $where = [];
        $where[] = ['park_id','=',$data['village_id']];
      //  $where[] = ['park_sys_type','=',$village_park_config['park_sys_type']] ;
        $where[] = ['exception_type','=',2];
        $where[] = ['del_time','<',1];
        if (!empty($data['date'])&&count($data['date'])>0){
            if (!empty($data['date'][0])){
                $where[] = ['accessTime','>=',strtotime($data['date'][0].' 00:00:00')];
            }
            if (!empty($data['date'][1])){
                $where[] = ['accessTime','<=',strtotime($data['date'][1].' 23:59:59')];
            }
        }
        if (!empty($data['param'])&&!empty($data['value'])){
            if ($data['param']==1){
                $where[] = ['user_name','like','%'.$data['value'].'%'];
            }elseif($data['param']==2){
                $where[] = ['user_phone','like','%'.$data['value'].'%'];

            }elseif($data['param']==3){
                $where[] = ['car_number','=',$data['value']];

            }
        }
        $count =$db_house_village_car_access_record->getCount($where);
        $list =$db_house_village_car_access_record->get_list($where,'label_id,park_name,park_time,order_id,total,accessType,accessImage,accessBigImage,record_id,accessMode,user_name,user_phone,car_number,accessTime,channel_id,channel_name',$data['page'],$data['limit']);
        foreach ($list as &$val){
            if($val['accessTime']){
                $val['accessTime'] = date('Y-m-d H:i:s',$val['accessTime']);
            }else{
                $val['accessTime'] = '--';
            }

        }
        $data1=[];
        $data1['list'] = $list;
        $data1['total_limit'] = $data['limit'];
        $data1['count'] = $count;
        return $data1;
    }


    /**
     * 电瓶车出入记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getElectricParkList($data){

        $db_in_park_electriccar=new InParkElectriccar();
        $where = [];
        $where[] = ['i.village_id','=',$data['village_id']];
        $count =$db_in_park_electriccar->getCounts($where);
        if (!empty($data['date'])&&count($data['date'])>0){
            if (!empty($data['date'][0])){
                $where[] = ['i.add_time','>=',strtotime($data['date'][0].' 00:00:00')];
            }
            if (!empty($data['date'][1])){
                $where[] = ['i.add_time','<=',strtotime($data['date'][1].' 23:59:59')];
            }
        }

        $list =$db_in_park_electriccar->getList($where,'i.*,c.car_user_name,c.car_user_phone',$data['page'],$data['limit']);
        foreach ($list as &$val){
            if($val['add_time']){
                $val['add_time'] = date('Y-m-d H:i:s',$val['add_time']);
            }else{
                $val['add_time'] = '--';
            }

        }
        $data1=[];
        $data1['list'] = $list;
        $data1['total_limit'] = $data['limit'];
        $data1['count'] = $count;
        return $data1;
    }

    /**
     * 储值车出入记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getTemporaryParkList($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_house_village_car_access_record=new HouseVillageCarAccessRecord();

        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $where = [];
        $where[] = ['park_id','=',$data['village_id']];
       //  $where[] = ['park_sys_type','=',$village_park_config['park_sys_type']] ;
        $where[] = ['car_type','=','storedCar'];
        $where[] = ['del_time','<',1];
        if (!empty($data['date'])&&count($data['date'])>0){
            if (!empty($data['date'][0])){
                $where[] = ['accessTime','>=',strtotime($data['date'][0].' 00:00:00')];
            }
            if (!empty($data['date'][1])){
                $where[] = ['accessTime','<=',strtotime($data['date'][1].' 23:59:59')];
            }
        }
        $count =$db_house_village_car_access_record->getCount($where);
        $list =$db_house_village_car_access_record->get_list($where,'order_id,stored_balance,total,park_time,park_name,total,accessType,accessImage,accessBigImage,record_id,accessMode,user_name,user_phone,car_number,accessTime,channel_id,channel_name',$data['page'],$data['limit']);
        foreach ($list as &$val){
            $val['accessType'] =$val['accessType']==1?'进场':'出场';
            $out_info=[];
            if (!empty($val['order_id'])){
                $out_info=$db_house_village_car_access_record->getOne(['order_id'=>$val['order_id'],'accessType'=>2],'stored_balance,total,park_time,order_id,accessType,record_id,accessMode,user_name,user_phone,car_number,accessTime,channel_id,channel_name');
            }
            $val['surplus_balance']=$val['stored_balance']-$val['total'];
            if($val['accessTime']>1){
                $val['in_accessTime'] = date('Y-m-d H:i:s',$val['accessTime']);//
            }else{
                $val['in_accessTime'] = '--';
            }
            if(!empty($out_info['accessTime'])&&$out_info['accessTime']>1){
                $val['out_accessTime'] = date('Y-m-d H:i:s',$out_info['accessTime']);
            }else{
                $val['out_accessTime'] = '--';
            }
            if(!empty($out_info['channel_name'])){
                $val['out_channel_name'] = $out_info['channel_name'];
            }else{
                $val['out_channel_name'] = ' ';
            }
            if(!empty($val['channel_name'])){
                $val['in_channel_name'] = $val['channel_name'];
            }else{
                $val['in_channel_name'] = ' ';
            }

        }
        $data1=[];
        $data1['list'] = $list;
        $data1['total_limit'] = $data['limit'];
        $data1['count'] = $count;
        return $data1;
    }

    /**
     * 储值车充值记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getTemporaryPayList($data){
        $db_house_village_car_access_record=new HouseNewPayOrder();
        $db_house_village=new HouseVillage();
        $village_info=$db_house_village->getOne($data['village_id'],'village_name');
        $where = [];
        $where[] =['village_id','=',$data['village_id']];
        $where[] = ['car_type','=','stored_type'];
        $where[] = ['order_type','=','park_new'];
        $where[] = ['is_paid','=',1];
        $count =$db_house_village_car_access_record->getPayCount($where);
        $list =$db_house_village_car_access_record->getPayLists($where,'pay_time,pay_money,car_number,stored_balance',$data['page'],$data['limit']);
        foreach ($list as &$val){
            $val['park_name']=$village_info['village_name'];

            if($val['pay_time']){
                $val['pay_time'] = date('Y-m-d H:i:s',$val['pay_time']);
            }else{
                $val['pay_time'] = '--';
            }
        }
        $data1=[];
        $data1['list'] = $list;
        $data1['total_limit'] = $data['limit'];
        $data1['count'] = $count;
        return $data1;
    }

    /**
     * 储值车记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function getTemporaryList($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_house_village_car_access_record=new HouseVillageParkingCar();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $where = [];
        $where[] =['village_id','=',$data['village_id']];
        $where[] =['park_sys_type','=',$village_park_config['park_sys_type']] ;
        $where[] = ['stored_card','<>',''];
        $count =$db_house_village_car_access_record->get_village_car_num($where);
        $list =$db_house_village_car_access_record->getHouseVillageParkingCarLists($where,'*',$data['page'],$data['limit']);
        foreach ($list as &$val){
            if($val['add_time']){
                $val['add_time'] = date('Y-m-d H:i:s',$val['add_time']);
            }else{
                $val['add_time'] = '--';
            }
        }
        $data1=[];
        $data1['list'] = $list;
        $data1['total_limit'] = $data['limit'];
        $data1['count'] = $count;
        return $data1;
    }

    public function getInParkInfo($car_number,$village_id){
        $inParkInfo=[];
        if (!empty($car_number)&&!empty($village_id)){
            $db_house_village_car_access_record=new HouseVillageCarAccessRecord();
            $where['car_number']=$car_number;
            $where['park_id']=$village_id;
            $where['accessType']=1;
            $where['is_out']=0;
            $inParkInfo=$db_house_village_car_access_record->getOne($where);
            if (!empty($inParkInfo)){
                $inParkInfo=$inParkInfo->toArray();
            }
        }

        return $inParkInfo;
    }

    public function getParkType(){
        return $this->park_type;
    }

    public function getParkProvice(){
        $city_arr = array('京', '津', '冀', '晋', '蒙', '辽', '吉', '黑', '沪', '苏', '浙', '皖', '闽', '赣', '鲁', '豫', '鄂', '湘', '粤', '桂', '琼', '渝', '川', '贵', '云', '藏', '陕', '甘', '青', '宁', '新');
        return $city_arr;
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
                if (isset($filed[$column])){
                    $data[$row][$filed[$column]] = $sheet->getCell($column . $row)->getValue();
                }
            }

        }
        return $data;
    }


    /**
     * 导出文件
     * @author:zhubaodi
     * @date_time: 2021/5/21 14:44
     */
    public function saveExcel($title, $data, $fileName)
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
     * 导入车位
     * @author:zhubaodi
     * @date_time: 2021/5/21 11:55
     */
    public function uplodePosition($village_id,$file, $upload_dir)
    {
        $service = new UploadFileService();
        $db_house_village_parking_position=new HouseVillageParkingPosition();
        $db_house_village_parking_garage=new HouseVillageParkingGarage();
        $savepath = $service->uploadFile($file, $upload_dir);
        $filed = [
            'A' => 'position_id',
            'B' => 'garage_num',
            'C' => 'position_num',
            'D'=>'position_pattern',
            'E'=>'position_status',
            'F' => 'position_area',
            'G' => 'position_note',
        ];
        $data = $this->readFile($_SERVER['DOCUMENT_ROOT'] . $savepath, $filed, 'Xlsx');
        $data_print = [];
        $res=[];
        $res['url'] ='';
        $res['error'] = 0;
        if (!empty($data)) {
            $data_print = [];
           //  print_r($data);die;
            foreach ($data as $value) {
                fdump_api([$value,$village_id], 'uplodePosition', 1);
                if (empty($value['garage_num']) && empty($value['position_num'])&&empty($value['position_pattern']) && empty($value['position_status'])&&empty($value['position_area'])&& empty($value['position_note'])){
                    continue;
                }

                if (empty($value['garage_num']) || empty($value['position_num'])) {
                    $value['failReason'] = '参数不全，请按照模板完整填写参数';
                    $data_print[] = $value;
                    continue;
                }
                $value['garage_num']=trim($value['garage_num']);
                $value['position_num']=trim($value['position_num']);
                $garage_info = $db_house_village_parking_garage->getOne(['garage_num' => $value['garage_num'], 'village_id' => $village_id]);
                $position_count=$db_house_village_parking_position->getCounts(['garage_id' => $garage_info['garage_id'], 'village_id' => $village_id]);
                if (empty($garage_info)) {
                    $value['failReason'] = '所属车库不存在，请正确填写参数';
                    $data_print[] = $value;
                    continue;
                }
                if (!empty($value['position_area']) && is_numeric($value['position_area']) == '') {
                    $value['failReason'] = '请正确上传车位面积';
                    $data_print[] = $value;
                    continue;
                }
                if (!empty($value['position_id']) && is_numeric($value['position_id']) == '') {
                    $value['failReason'] = '请正确上传车位编号';
                    $data_print[] = $value;
                    continue;
                }
                $position_info = $db_house_village_parking_position->getFind(['position_num' => $value['position_num']]);

                //添加车位
                if (empty($value['position_id'])){
                    if ($position_info) {
                        if ($position_info['position_num'] == $value['position_num'] && $position_info['garage_id'] == $garage_info['garage_id'] ) {
                            $value['failReason'] = '车位号已存在，请正确填写参数';
                            $data_print[] = $value;
                            continue;
                        }
                    }
                    if ($position_count>=$garage_info['position_count']){
                        $value['failReason'] = '当前车位数量已到达车库设置的车位总数，请正确填写参数';
                        $data_print[] = $value;
                        continue;
                    }

                    $electric_data = [
                        'garage_id' => $garage_info['garage_id'],
                        'position_num' => $value['position_num'],
                        'position_area' => $value['position_area'],
                        'position_note' => $value['position_note'],
                        'village_id' => $village_id,
                        'position_pattern' => 1,
                    ];
                    fdump_api([$electric_data], 'uplodePosition', 1);
                    $electric_id = $db_house_village_parking_position->addOne($electric_data);
                    if (!$electric_id) {
                        $value['failReason'] = '添加失败，请正确填写参数';
                        $data_print[] = $value;
                        continue;
                    }
                }else{
                    $position_info1 = $db_house_village_parking_position->getFind(['position_id' => $value['position_id']]);
                    if (empty($position_info1)){
                        if ($position_info) {
                            if ($position_info['position_num'] == $value['position_num'] && $position_info['garage_id'] == $garage_info['garage_id'] ) {
                                $value['failReason'] = '车位号已存在，请正确填写参数';
                                $data_print[] = $value;
                                continue;
                            }
                        }

                        $electric_data = [
                            'garage_id' => $garage_info['garage_id'],
                            'position_num' => $value['position_num'],
                            'position_area' => $value['position_area'],
                            'position_note' => $value['position_note'],
                            'village_id' => $village_id,
                            'position_pattern' => 1,
                        ];
                        fdump_api([$electric_data], 'uplodePosition', 1);

                        $electric_id = $db_house_village_parking_position->addOne($electric_data);
                        if (!$electric_id) {
                            $value['failReason'] = '添加失败，请正确填写参数';
                            $data_print[] = $value;
                            continue;
                        }
                    }else{
                        if ($position_info) {
                            if ($value['position_id']!=$position_info['position_id']&&$position_info['position_num'] == $value['position_num'] && $position_info['garage_id'] == $garage_info['garage_id'] ) {
                                $value['failReason'] = '车位号已存在，请正确填写参数';
                                $data_print[] = $value;
                                continue;
                            }
                        }
                        if ($position_count>=$garage_info['position_count']){
                            $value['failReason'] = '当前车位数量已到达车库设置的车位总数，请正确填写参数';
                            $data_print[] = $value;
                            continue;
                        }
                        $electric_data = [
                            'garage_id' => $garage_info['garage_id'],
                            'position_num' => $value['position_num'],
                            'position_area' => $value['position_area'],
                            'position_note' => $value['position_note'],
                            'village_id' => $village_id,
                            'position_pattern' => 1,
                        ];
                        fdump_api([$electric_data], 'uplodePosition', 1);
                        $electric_id = $db_house_village_parking_position->saveOne(['position_id'=>$value['position_id']],$electric_data);
                        if (!$electric_id) {
                            $value['failReason'] = '编辑失败，请正确填写参数';
                            $data_print[] = $value;
                            continue;
                        }
                    }

                }
            }
            if (!empty($data_print)) {
                $title = ['车位编号', '车库名称', '车位号', '车位模式','车位状态','车位面积', '备注',  '失败原因'];
                $res = $this->saveExcel($title, $data_print, '批量导入车位失败数据列表' . time());
            }

        }
        return $res;
    }


    /**
     * 导入车辆
     * @author:zhubaodi
     * @date_time: 2021/5/21 11:55
     */
    public function uplodeCar($village_id,$file, $upload_dir)
    {
        $service = new UploadFileService();
        $db_house_village_parking_position=new HouseVillageParkingPosition();
        $db_house_village_parking_garage=new HouseVillageParkingGarage();
        $db_house_village_parking_car=new HouseVillageParkingCar();
        $savepath = $service->uploadFile($file, $upload_dir);
        $filed = [
            'A' => 'car_id',
            'B' => 'province',
            'C' => 'car_number',
            'D' => 'garage_num',
            'E' => 'position_num',
            'F' => 'car_stop_num',
            'G' => 'car_user_name',
            'H' => 'car_user_phone',
        ];
        $data = $this->readFile($_SERVER['DOCUMENT_ROOT'] . $savepath, $filed, 'Xlsx');
        $data_print = [];
        $res=[];
        $res['url'] ='';
        $res['error'] = 0;
        if (!empty($data)) {
            $data_print = [];
            foreach ($data as $value) {
                fdump_api($value, 'uplodeCar', 1);
                if (empty($value['garage_num']) && empty($value['position_num'])&&empty($value['province']) && empty($value['car_number'])) {
                    continue;
                }

                if (empty($value['garage_num']) || empty($value['position_num'])||empty($value['province']) || empty($value['car_number'])) {
                    $value['failReason'] = '参数不全，请按照模板完整填写参数';
                    $data_print[] = $value;
                    continue;
                }
                $garage_info = $db_house_village_parking_garage->getOne(['garage_num' => $value['garage_num'], 'village_id' => $village_id]);
                if (empty($garage_info)) {
                    $value['failReason'] = '所属车库不存在，请正确填写参数';
                    $data_print[] = $value;
                    continue;
                }
                $position_info = $db_house_village_parking_position->getFind(['position_num' => $value['position_num'],'village_id' => $village_id]);
                if (empty($position_info)) {
                    $value['failReason'] = '所属车位不存在，请正确填写参数';
                    $data_print[] = $value;
                    continue;
                }
                $car_info = $db_house_village_parking_car->getFind(['province' => $value['province'],'car_number'=>$value['car_number'],'village_id' => $village_id]);

                if (empty($value['car_stop_num'])){
                    $value['car_stop_num']=' ';
                }
                if (empty($value['car_user_name'])){
                    $value['car_user_name']=' ';
                }
                if (empty($value['car_user_phone'])){
                    $value['car_user_phone']=' ';
                }
                //添加车辆
                if (empty($value['car_id'])){
                    if ($car_info) {
                        $value['failReason'] = '车辆已存在，请正确填写参数';
                        $data_print[] = $value;
                        continue;
                    }

                    $electric_data = [
                        'car_position_id' => $position_info['position_id'],
                        'province' => $value['province'],
                        'car_number' => $value['car_number'],
                        'car_stop_num' => $value['car_stop_num'],
                        'car_user_name' => $value['car_user_name'],
                        'car_user_phone' => $value['car_user_phone'],
                        'village_id' => $village_id,
                        'examine_status'=>1,
                        'examine_time'=>time(),
                        'car_addtime' => time(),
                    ];
                    fdump_api($electric_data, 'uplodeCar', 1);
                    $electric_id = $db_house_village_parking_car->addHouseVillageParkingCar($electric_data);
                    if (!$electric_id) {
                        $value['failReason'] = '添加失败，请正确填写参数';
                        $data_print[] = $value;
                        continue;
                    }
                }else{
                    $car_info1 = $db_house_village_parking_car->getFind(['car_id' => $value['car_id']]);
                    if (empty($car_info1)){
                        if ($car_info) {
                              $value['failReason'] = '车辆已存在，请正确填写参数';
                                $data_print[] = $value;
                                continue;
                        }
                        $electric_data = [
                            'car_position_id' => $position_info['position_id'],
                            'province' => $value['province'],
                            'car_number' => $value['car_number'],
                            'car_stop_num' => $value['car_stop_num'],
                            'car_user_name' => $value['car_user_name'],
                            'car_user_phone' => $value['car_user_phone'],
                            'village_id' => $village_id,
                            'examine_status'=>1,
                            'examine_time'=>time(),
                            'car_addtime' => time(),
                        ];
                        fdump_api($electric_data, 'uplodePosition', 1);
                        $electric_id = $db_house_village_parking_car->addHouseVillageParkingCar($electric_data);
                        if (!$electric_id) {
                            $value['failReason'] = '添加失败，请正确填写参数';
                            $data_print[] = $value;
                            continue;
                        }
                    }else{
                        if ($car_info) {
                            if ($value['car_id']!=$car_info['car_id']&&$car_info['province'] == $value['province'] && $car_info['car_number'] == $value['car_number'] ) {
                                $value['failReason'] = '车辆已存在，请正确填写参数';
                                $data_print[] = $value;
                                continue;
                            }
                        }
                        $electric_data = [
                            'car_position_id' => $position_info['position_id'],
                            'province' => $value['province'],
                            'car_number' => $value['car_number'],
                            'car_stop_num' => $value['car_stop_num'],
                            'car_user_name' => $value['car_user_name'],
                            'car_user_phone' => $value['car_user_phone'],
                            'village_id' => $village_id,
                            'examine_status'=>1,
                            'examine_time'=>time(),
                            'car_addtime' => time(),
                        ];
                        fdump_api($electric_data, 'uplodePosition', 1);
                        $electric_id = $db_house_village_parking_car->editHouseVillageParkingCar(['car_id'=>$value['car_id']],$electric_data);
                        if (!$electric_id) {
                            $value['failReason'] = '编辑失败，请正确填写参数';
                            $data_print[] = $value;
                            continue;
                        }
                    }

                }
            }
            if (!empty($data_print)) {
                $title = ['车辆编号','省份','车牌号码', '车库名称', '车位号', '停车卡号', '车主姓名','车主手机号','失败原因'];
                $res = $this->saveExcel($title, $data_print, '批量导入车辆失败数据列表' . time());
            }

        }
        return $res;

    }


    /**
     * 导出车位模板
     * @author:zhubaodi
     * @date_time: 2021/5/21 11:55
     */
    public function downPositionModel()
    {
        $data_print[]=['','测试车库','ceshi','真实车位','已使用','10',''];
        $title = ['车位编号', '车库名称', '车位号', '车位模式','车位状态','车位面积', '备注'];
        $res = $this->saveExcel($title, $data_print, '导入车位模板' . time());
        return $res;
    }


    /**
     * 导出车辆模板
     * @author:zhubaodi
     * @date_time: 2021/5/21 11:55
     */
    public function downCarModel()
    {
        $data_print[]=['','皖','A12345','测试车库','ceshi','11111111','测试车主','13812345678'];
        $title = ['车辆编号','省份','车牌号码', '车库名称', '车位号', '停车卡号', '车主姓名','车主手机号'];
        $res = $this->saveExcel($title, $data_print, '导入车辆模板' . time());
        return $res;

    }


    /**
     *导出车位
     * @author: zhubaodi
     * @date : 2021/6/26
     */
    public function downPosition($data)
    {
        $db_house_village_parking_position=new HouseVillageParkingPosition();
        $where['pp.village_id']=$data['village_id'];
        if (!empty($data['garage_id'])){
            $where['pp.garage_id']=$data['garage_id'];
        }
        if (!empty($data['position_num'])){
            $where['pp.position_num']=$data['position_num'];
        }
        if (!empty($data['position_status'])){
            $where['pp.position_status']=$data['position_status'];
        }

        $list=$db_house_village_parking_position->getLists($where,'*',$page=0);
        $data_list=[];
        if (!empty($list)){
            $list=$list->toArray();
            if (!empty($list)){
                foreach ($list as $k=>$vv){
                    $data_list[$k]['position_id']=$vv['position_id'];
                    $data_list[$k]['garage_num']=$vv['garage_num'];
                    $data_list[$k]['position_num']=$vv['position_num'];
                    if ($vv['position_pattern']==1){
                        $data_list[$k]['position_pattern_txt']='真实车位';
                    }else{
                        $data_list[$k]['position_pattern_txt']='虚拟车位';
                    }

                    if ($vv['position_status']==1){
                        $data_list[$k]['position_status_txt']='空置';
                    }
                    if ($vv['position_status']==2){
                        $data_list[$k]['position_status_txt']='已使用';
                    }
                    $data_list[$k]['position_area']=$vv['position_area'];
                    $data_list[$k]['position_note']=$vv['position_note'];
                }
            }
        }

        if (!empty($data_list)){
            $filename='车位列表';
            $data1['list'] = $data_list;
            $title =['车位编号', '车库名称', '车位号', '车位模式','车位状态','车位面积', '备注'];
            $res = $this->saveExcel($title, $data_list, $filename . time());
            return $res;
        }else{
            throw new \think\Exception("暂无数据");
        }

    }

    /**
     *导出车辆
     * @author: zhubaodi
     * @date : 2021/6/26
     */
    public function downCar($data)
    {
        $db_house_village_parking_car=new HouseVillageParkingCar();
        $where=[];
        if (!empty($data['search_type'])&&!empty($data['search_value'])){
            switch ($data['search_type']) {
                case '1'://车牌号
                    $car_number_1 = preg_replace("/[\x{4e00}-\x{9fa5}]/iu", "", trim($_GET['search_value'])); //这样是去掉汉字
                    $where['a.car_number'] = array('like', '%' . $car_number_1 . '%');
                    break;
                case '2': //使用状态
                    //todo 待修改
                    $where['a.car_stop_num'] = array('like', '%' . $_GET['search_value'] . '%');
                    break;
                case '3'://车位号
                    $where['b.position_num'] = array('like', '%' . $_GET['search_value'] . '%');
                    break;
            }
        }
        $where['a.village_id'] = $data['village_id'];
        $field = 'a.*,b.position_num,g.garage_num';
        $data_list=[];
        $info_list=$db_house_village_parking_car->getList($where,$field,$page=0);
        if (!empty($info_list)){
            $info_list=$info_list->toArray();
        }
        if (!empty($info_list)) {
            foreach ($info_list as $k => $v) {
                $data_list[$k]['car_id']=$v['car_id'];
                $data_list[$k]['province']=$v['province'];
                $data_list[$k]['car_number']=$v['car_number'];
                $data_list[$k]['garage_num']=$v['garage_num'];
                $data_list[$k]['position_num']=$v['position_num'];
                $data_list[$k]['car_stop_num']=$v['car_stop_num'];
                $data_list[$k]['car_user_name']=$v['car_user_name'];
                $data_list[$k]['car_user_phone']=$v['car_user_phone'];
            }
        }
        if (!empty($data_list)){
            $filename='车辆列表';
            $data1 = $data_list;
            $title = ['车辆编号','省份','车牌号码', '车库名称', '车位号', '停车卡号', '车主姓名','车主手机号'];
            $res = $this->saveExcel($title, $data1, $filename . time());
            return $res;
        }else{
            throw new \think\Exception("暂无数据");
        }

    }


    public function getAreaList($data){
        $db_house_village_public_area=new HouseVillagePublicArea();
        $db_house_village_parking_garage=new HouseVillageParkingGarage();
        $area_list=$db_house_village_public_area->getList(['village_id'=>$data['village_id'],'status'=>1],'public_area_id,public_area_name');
        $garage_list=$db_house_village_parking_garage->getLists(['village_id'=>$data['village_id'],'status'=>1],'garage_id,garage_num');
        if (!empty($area_list)){
            $area_list=$area_list->toArray();
        }
        if (!empty($garage_list)){
            $garage_list=$garage_list->toArray();
        }
        $data_list=[];
        if (!empty($garage_list)){
            foreach ($garage_list as $v1){
                $list=[];
                $list['id']=$v1['garage_id'];
                $list['garage_num']=$v1['garage_num'];
                $list['area_type']=2;
                $data_list[]= $list;
            }
        }
        if (!empty($area_list)){
            foreach ($area_list as $v11){
                $list=[];
                $list['id']=$v11['public_area_id'];
                $list['garage_num']=$v11['public_area_name'];
                $list['area_type']=1;
                $data_list[]= $list;
            }
        }

        return ['list'=>$data_list];
    }

    /**
     * 查询不在场标签
     * @author:zhubaodi
     * @date_time: 2022/4/21 19:04
     */
    public function getParkLabelList($data){
        $db_house_village_label= new HouseVillageLabel();
        $label_list=$db_house_village_label->getList(['c.cat_function'=>$data['cat_function'],'c.status'=>1,'l.is_delete'=>0,'l.status'=>0],'l.*');
        return $label_list;
    }


    /**
     * 不在场车辆记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function downOutPark($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_house_village_car_access_record=new HouseVillageCarAccessRecord();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $where = [];
        $where[] = ['park_id','=',$data['village_id']];
        //  $where[] = ['park_sys_type','=',$village_park_config['park_sys_type']] ;
        $where[] = ['exception_type','=',2];
        $where[]=['accessType','=',2];
        $where[] = ['del_time','<',1];
        if (!empty($data['date'])&&count($data['date'])>0){
            if (!empty($data['date'][0])){
                $where[] = ['accessTime','>=',strtotime($data['date'][0].' 00:00:00')];
            }
            if (!empty($data['date'][1])){
                $where[] = ['accessTime','<=',strtotime($data['date'][1].' 23:59:59')];
            }
        }
        $data_list=[];
        $list =$db_house_village_car_access_record->get_list($where,'park_name,label_id,total,accessType,accessImage,accessBigImage,record_id,accessMode,user_name,user_phone,car_number,accessTime,channel_id,channel_name');
        foreach ($list as $k=>&$val){
            if($val['accessTime']){
                $val['accessTime'] = date('Y-m-d H:i:s',$val['accessTime']);
            }else{
                $val['accessTime'] = '--';
            }
            $data_list[$k]['order_id']=$val['order_id'];
            $data_list[$k]['park_name']=$val['park_name'];
            $data_list[$k]['car_number']=$val['car_number'];
            $data_list[$k]['car_type']=$val['car_type'];
            $data_list[$k]['user_name']=$val['user_name'];
            $data_list[$k]['user_phone']=$val['user_phone'];
            $data_list[$k]['channel_name']=$val['channel_name'];
            $data_list[$k]['accessTime']=$val['accessTime'];
            $data_list[$k]['accessTime']=$val['accessTime'];
            $data_list[$k]['accessTime']=$val['accessTime'];
        }

        if (!empty($data_list)){
            $filename='不在场车辆记录';
            $title =['订单编号','车场','车牌号','车辆类型','车主姓名','车主手机号','出场通道','出场时间','标签'];
            $res = $this->saveExcel($title, $data_list, $filename . time());
            return $res;
        }else{
            throw new \think\Exception("暂无数据");
        }

    }


    /**
     * 手动开闸记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function downOpenGate($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_house_village_car_access_record=new HouseVillageCarAccessRecord();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $where = [];
        $where[] = ['park_id','=',$data['village_id']];
        $where[] = ['park_sys_type','=',$village_park_config['park_sys_type']] ;
        $where[] = ['accessMode','=',7];
        $where[] = ['del_time','<',1];
        if (!empty($data['date'])&&count($data['date'])>0){
            if (!empty($data['date'][0])){
                $where[] = ['accessTime','>=',strtotime($data['date'][0].' 00:00:00')];
            }
            if (!empty($data['date'][1])){
                $where[] = ['accessTime','<=',strtotime($data['date'][1].' 23:59:59')];
            }
        }
        $list =$db_house_village_car_access_record->get_list($where,'total,accessType,accessImage,accessBigImage,record_id,accessMode,user_name,user_phone,car_number,accessTime,channel_id,channel_name');
        $data_list=[];
        foreach ($list as $k=>&$val){
            $val['accessType'] =$val['accessType']==1?'进场':'出场';
            if($val['accessTime']){
                $val['accessTime'] = date('Y-m-d H:i:s',$val['accessTime']);
            }else{
                $val['accessTime'] = '--';
            }
            $out_info=[];
            if (!empty($val['order_id'])){
                $out_info=$db_house_village_car_access_record->getOne(['order_id'=>$val['order_id'],'accessType'=>2],'optname,order_id,accessType,record_id,accessMode,user_name,user_phone,car_number,accessTime,channel_id,channel_name');
            }
            $data_list[$k]['order_id']=$val['order_id'];
            $data_list[$k]['park_name']=$val['park_name'];
            $data_list[$k]['car_number']=$val['car_number'];
            $data_list[$k]['car_type']=$val['car_type'];
            $data_list[$k]['user_name']=$val['user_name'];
            $data_list[$k]['user_phone']=$val['user_phone'];
            $data_list[$k]['channel_name']=$val['channel_name'];
            $data_list[$k]['accessTime']=$val['accessTime'];
            $data_list[$k]['out_channel_name']=empty($out_info['channel_name'])?'--':$out_info['channel_name'];
            $data_list[$k]['out_accessTime']=empty($out_info['accessTime'])?'--':$out_info['accessTime'];
            $data_list[$k]['optname']=empty($out_info['optname'])?'--':$out_info['optname'];

        }
        if (!empty($data_list)){
            $filename='手动开闸记录';
            $title =['订单编号','车场','车牌号','车辆类型','车主姓名','车主任手机号','入场通道','入场时间','出场通道','出场时间','操作员'];
            $res = $this->saveExcel($title, $data_list, $filename . time());
            return $res;
        }else{
            throw new \think\Exception("暂无数据");
        }
    }


    /**
     * 临时车进出记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function downTempPark($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_house_village_car_access_record=new HouseVillageCarAccessRecord();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $where = [];
        $where[] = ['park_id','=',$data['village_id']];
        $where[] = ['park_sys_type','=',$village_park_config['park_sys_type']] ;
        $where[] = ['accessMode','in',[4,6,9]];
        $where[]=['accessType','=',1];
        $where[] = ['del_time','<',1];
        if (!empty($data['date'])&&count($data['date'])>0){
            if (!empty($data['date'][0])){
                $where[] = ['accessTime','>=',strtotime($data['date'][0].' 00:00:00')];
            }
            if (!empty($data['date'][1])){
                $where[] = ['accessTime','<=',strtotime($data['date'][1].' 23:59:59')];
            }
        }
        $data_list=[];
        $list =$db_house_village_car_access_record->get_list($where,'park_name,order_id,total,accessType,accessImage,accessBigImage,record_id,accessMode,user_name,user_phone,car_number,accessTime,channel_id,channel_name');
        foreach ($list as $k=>&$val){
            $val['accessType'] =$val['accessType']==1?'进场':'出场';
            if($val['accessTime']){
                $val['accessTime'] = date('Y-m-d H:i:s',$val['accessTime']);
            }else{
                $val['accessTime'] = '--';
            }
            $out_info=[];
            if (!empty($val['order_id'])){
                $out_info=$db_house_village_car_access_record->getOne(['order_id'=>$val['order_id'],'accessType'=>2],'park_time,totalMoney,deductionTotal,total,pay_type,pay_time,order_id,accessType,record_id,accessMode,user_name,user_phone,car_number,accessTime,channel_id,channel_name');
            }
            $data_list[$k]['order_id']=$val['order_id'];
            $data_list[$k]['park_name']=$val['park_name'];
            $data_list[$k]['car_number']=$val['car_number'];
            $data_list[$k]['car_type']=$val['car_type'];
            $data_list[$k]['user_name']=$val['user_name'];
            $data_list[$k]['user_phone']=$val['user_phone'];
            $data_list[$k]['channel_name']=$val['channel_name'];
            $data_list[$k]['accessTime']=$val['accessTime'];
            $data_list[$k]['out_channel_name']=empty($out_info['channel_name'])?'--':$out_info['channel_name'];
            $data_list[$k]['out_accessTime']=empty($out_info['accessTime'])?'--':$out_info['accessTime'];
            $data_list[$k]['park_time']=empty($out_info['park_time'])?'--':$out_info['park_time'];
            $data_list[$k]['totalMoney']=empty($out_info['totalMoney'])?'--':$out_info['totalMoney'];
            $data_list[$k]['deductionTotal']=empty($out_info['deductionTotal'])?'--':$out_info['deductionTotal'];
            $data_list[$k]['total']=empty($out_info['total'])?'--':$out_info['total'];
            $data_list[$k]['pay_type']=empty($out_info['pay_type'])?'--':$out_info['pay_type'];
            $data_list[$k]['pay_time']=empty($out_info['pay_time'])?'--':$out_info['pay_time'];
        }
        if (!empty($data_list)){
            $filename='临时车进出记录';
            $title =['订单编号','车场','车牌号','车辆类型','车主姓名','车主任手机号','入场通道','入场时间','出场通道','出场时间','停车时间','应付金额（元）','优惠券','实付金额（元）','支付类型','支付时间'];
            $res = $this->saveExcel($title, $data_list, $filename . time());
            return $res;
        }else{
            throw new \think\Exception("暂无数据");
        }
    }

    /**
     * 月租车进出记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function downMonthPark($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_house_village_car_access_record=new HouseVillageCarAccessRecord();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $where = [];
        $where[] = ['park_id','=',$data['village_id']];
        $where[] = ['park_sys_type','=',$village_park_config['park_sys_type']] ;
        $where[] = ['accessMode','=',5];
        $where[]=['accessType','=',1];
        $where[] = ['del_time','<',1];
        if (!empty($data['date'])&&count($data['date'])>0){
            if (!empty($data['date'][0])){
                $where[] = ['accessTime','>=',strtotime($data['date'][0].' 00:00:00')];
            }
            if (!empty($data['date'][1])){
                $where[] = ['accessTime','<=',strtotime($data['date'][1].' 23:59:59')];
            }
        }
        $list =$db_house_village_car_access_record->get_list($where,'order_id,accessType,record_id,accessMode,user_name,user_phone,car_number,accessTime,channel_id,channel_name');
        $data_list=[];
        foreach ($list as $k=>&$val){
            if($val['accessTime']){
                $val['accessTime'] = date('Y-m-d H:i:s',$val['accessTime']);
            }else{
                $val['accessTime'] = '--';
            }
            $out_info=[];
            if (!empty($val['order_id'])){
                $out_info=$db_house_village_car_access_record->getOne(['order_id'=>$val['order_id'],'accessType'=>2],'order_id,accessType,record_id,accessMode,user_name,user_phone,car_number,accessTime,channel_id,channel_name');
            }
            $data_list[$k]['order_id']=$val['order_id'];
            $data_list[$k]['park_name']=$val['park_name'];
            $data_list[$k]['car_number']=$val['car_number'];
            $data_list[$k]['car_type']=$val['car_type'];
            $data_list[$k]['user_name']=$val['user_name'];
            $data_list[$k]['user_phone']=$val['user_phone'];
            $data_list[$k]['channel_name']=$val['channel_name'];
            $data_list[$k]['accessTime']=$val['accessTime'];
            $data_list[$k]['out_channel_name']=empty($out_info['channel_name'])?'--':$out_info['channel_name'];
            $data_list[$k]['out_accessTime']=empty($out_info['accessTime'])?'--':$out_info['accessTime'];
        }
        if (!empty($data_list)){
            $filename='月租车进出记录';
            $title =['订单编号','车场','车牌号','车辆类型','车主姓名','车主手机号','入场通道','入场时间','出场通道','出场时间'];
            $res = $this->saveExcel($title, $data_list, $filename . time());
            return $res;
        }else{
            throw new \think\Exception("暂无数据");
        }
    }

    /**
     * 在场车辆记录
     * @author:zhubaodi
     * @date_time: 2022/3/11 16:33
     */
    public function downInPark($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_house_village_car_access_record=new HouseVillageCarAccessRecord();
        $village_park_config=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $where = [];
        $where[] = ['park_id','=',$data['village_id']];
        $where[] = ['park_sys_type','=',$village_park_config['park_sys_type']] ;
        $where[] = ['accessType','=',1];
        $where[] = ['is_out','=',0];
        $where[] = ['del_time','<',1];
        if (!empty($data['date'])&&count($data['date'])>0){
            if (!empty($data['date'][0])){
                $where[] = ['accessTime','>=',strtotime($data['date'][0].' 00:00:00')];
            }
            if (!empty($data['date'][1])){
                $where[] = ['accessTime','<=',strtotime($data['date'][1].' 23:59:59')];
            }
        }
        $list =$db_house_village_car_access_record->get_list($where,'order_id,record_id,user_name,user_phone,car_number,accessTime,park_name,channel_id,channel_name');
        $data_list=[];
        foreach ($list as $k=>&$val){
            $val['car_type']='汽车';
            if($val['accessTime']){
                $val['accessTime'] = date('Y-m-d H:i:s',$val['accessTime']);
            }else{
                $val['accessTime'] = '--';
            }
            $data_list[$k]['order_id']=$val['order_id'];
            $data_list[$k]['park_name']=$val['park_name'];
            $data_list[$k]['car_number']=$val['car_number'];
            $data_list[$k]['car_type']=$val['car_type'];
            $data_list[$k]['user_name']=$val['user_name'];
            $data_list[$k]['user_phone']=$val['user_phone'];
            $data_list[$k]['channel_name']=$val['channel_name'];
            $data_list[$k]['accessTime']=$val['accessTime'];

        }
        if (!empty($data_list)){
            $filename='在场车辆记录';
            $title =['订单编号','车场','车牌号','车辆类型','车主姓名','车主任手机号','入场通道','入场时间'];
            $res = $this->saveExcel($title, $data_list, $filename . time());
            return $res;
        }else{
            throw new \think\Exception("暂无数据");
        }
    }

    /**
     * 智慧停车场批量同步
     * @author:zhubaodi
     * @date_time: 2022/4/28 13:43
     */
    public function sysParkCarDevice($data){

        $res=invoke_cms_model('House_village_parking_car/sysParkCarDevice',['village_id'=>$data['village_id']], true);
        return $res;
    }

    public function open_gate($data){
        $db_house_village_park_config=new HouseVillageParkConfig();
        $db_park_passage=new ParkPassage();
        $db_park_plateresult_log=new ParkPlateresultLog();
        $db_park_open_log=new ParkOpenLog();
        $db_in_park = new InPark();
        $db_out_park = new OutPark();
        $db_house_village = new HouseVillage();
        $db_house_village_car_access_record = new HouseVillageCarAccessRecord();
        $park_config_info=$db_house_village_park_config->getFind(['village_id'=>$data['village_id']]);
        $res='0';
        $now_time=time();
        if ($park_config_info['park_sys_type']=='D3'){
            $passage_info=$db_park_passage->getFind(['village_id'=>$data['village_id'],'id'=>$data['id']]);
            if (!empty($passage_info)){
                $where='';
                if ($passage_info['passage_direction']==1){
                    if (!empty($data['car_number'])){
                        $park_log_data = [];
                        $park_log_data['open_type'] = 3;
                        $park_log_data['car_number'] = $data['car_number'];
                        $park_log_data['channel_id'] = $passage_info['device_number'];
                        $park_log_data['park_type'] = $passage_info['passage_direction']==1?1:2;
                        $park_log_data['add_time'] = time();
                        $res=$db_park_open_log->add($park_log_data);
                        return $res;
                    }
                    $start_time=time() - 300;
                    $end_time=time() + 150;
                    $where=[
                        ['park_type','=',1],
                        ['channel_id','=',$passage_info['device_number']],
                        ['add_time','>=',$start_time],
                        ['add_time','<=',$end_time]

                    ];

                }
                if ($passage_info['passage_direction']==0){
                    if (!empty($data['car_number'])){
                        $car_access_record = [];
                        $car_access_record['channel_id']=$passage_info['id'];
                        $car_access_record['channel_number']=$passage_info['channel_number'];
                        $car_access_record['channel_name']=$passage_info['passage_name'];
                        $village_info = $db_house_village->getOne($passage_info['village_id'], 'village_name');
                        $in_park_pay_info = $db_in_park->getOne1(['car_number' => $data['car_number'], 'park_id' => $passage_info['village_id'], 'park_sys_type' => 'D3', 'is_out' => 0]);
                        if (!empty($in_park_pay_info)) {
                            $out_park_info = $db_in_park->getOne1(['car_number' => $data['car_number'], 'park_id' => $passage_info['village_id'], 'park_sys_type' => 'D3', 'is_out' => 1]);
                            if (empty($out_park_info)){
                                $park_data = [];
                                $park_data['out_time'] = $now_time;
                                $park_data['is_out'] = 1;
                                $park_data['is_paid'] = 1;
                                $res_in=$db_in_park->saveOne(['car_number' => $data['car_number'], 'park_id' => $passage_info['village_id'], 'park_sys_type' => 'D3', 'is_out' => 0], $park_data);
                                fdump_api([$res_in,$res_in,$data['car_number'],$passage_info['village_id']],'open_gate_0519',1);
                                $out_data = [];
                                $out_data['car_number'] = $data['car_number'];
                                if (!empty($in_park_pay_info)) {
                                    $out_data['in_time'] = $in_park_pay_info['in_time'];
                                    $out_data['order_id'] = $in_park_pay_info['order_id'];
                                }
                                $out_data['out_time'] = $now_time;
                                $out_data['park_id'] = $passage_info['village_id'];
                                $out_data['pay_type'] = 'cash';
                                $out_data['total'] = $data['price'];
                                $starttime = time() - 30;
                                $endtime = time() + 30;
                                $park_where = [
                                    ['car_number', '=', $data['car_number']],
                                    ['park_id', '=', $passage_info['village_id']],
                                    ['out_time', '>=', $starttime],
                                    ['out_time', '<=', $endtime],
                                ];
                                fdump_api([$park_where,$out_data],'open_gate_0519',1);
                                $park_info_car = $db_out_park->getOne($park_where);
                                //写入车辆入场表
                                if (empty($park_info_car)) {
                                    $insert_id= $db_out_park->insertOne($out_data);
                                }
                                $park_where = [
                                    ['car_number', '=', $data['car_number']],
                                    ['park_id', '=', $passage_info['village_id']],
                                    ['accessType', '=',1],
                                    ['is_out', '=', 0],
                                ];
                                $park_info_car111 = $db_house_village_car_access_record->getOne($park_where);
                                fdump_api([$park_info_car111,$park_where],'open_gate_0519',1);
                                $car_access_record['business_type'] = 0;
                                $car_access_record['business_id'] = $passage_info['village_id'];
                                $car_access_record['car_number'] = $data['car_number'];
                                $car_access_record['accessType'] = 2;
                                $car_access_record['coupon_id'] = isset($park_temp_info['coupon_id'])?$park_temp_info['coupon_id']:0;
                                $car_access_record['park_time'] =$data['park_time']*60 ;
                                $car_access_record['total'] =$data['price'];
                                $car_access_record['accessTime'] = $now_time;
                                if (empty($park_info_car111)){
                                    $car_access_record['exception_type'] = 2;
                                }else{
                                    $db_house_village_car_access_record->saveOne(['record_id'=>$park_info_car111['record_id']],['is_out'=>1]);
                                }
                                $car_access_record['accessMode'] = 7;
                                $car_access_record['park_sys_type'] = 'D3';
                                $car_access_record['is_out'] = 1;
                                $car_access_record['park_id'] = $passage_info['village_id'];
                                $car_access_record['park_name'] = $village_info['village_name']?$village_info['village_name']:'';
                                $car_access_record['order_id'] = $park_info_car111['order_id'];
                                //  $car_access_record['total'] = 0;
                                // 支付类型,cash:现金支付，wallet:余额支付,sweepcode:扫码支付,escape:逃单出场
                                // cash 现金支付  wallet 电子钱包、免密支付  sweepcode 扫码枪支付微信，或支付宝等 monthuser 月卡支付 free 免费放行 scancode 通道扫码支付微信，或支付宝 escape 逃单出场
                                //交易流水号(pay_type为wallet、scancode、sweepcode必传)
                                $car_access_record['pay_type'] ='cash';
                                $car_access_record['update_time'] = $now_time;
                                $car_access_record['trade_no'] = time() . rand(10, 99) . sprintf("%08d", $passage_info['village_id']);
                                if (isset($insert_id)) {
                                    $car_access_record['from_id'] = $insert_id;
                                }
                                fdump_api([$car_access_record],'open_gate_0519',1);
                                $record_id = $db_house_village_car_access_record->addOne($car_access_record);
                                fdump_api([$record_id,$car_access_record],'open_gate_0519',1);
                            }
                            elseif ($out_park_info['out_time']>$in_park_pay_info['in_time']){
                                    $out_data = [];
                                    $out_data['car_number'] = $data['car_number'];
                                    $out_data['out_time'] = $now_time;
                                    $out_data['park_id'] = $passage_info['village_id'];
                                    $out_data['pay_type'] = 'cash';
                                    $out_data['total'] = $data['price'];
                                    $starttime = time() - 30;
                                    $endtime = time() + 30;
                                    $park_where = [
                                        ['car_number', '=', $data['car_number']],
                                        ['park_id', '=', $passage_info['village_id']],
                                        ['out_time', '>=', $starttime],
                                        ['out_time', '<=', $endtime],
                                    ];
                                    fdump_api([$park_where,$out_data],'open_gate_0519',1);
                                    $park_info_car = $db_out_park->getOne($park_where);
                                    //写入车辆入场表
                                    if (empty($park_info_car)) {
                                        $insert_id= $db_out_park->insertOne($out_data);
                                    }
                                    $car_access_record['business_type'] = 0;
                                    $car_access_record['business_id'] = $passage_info['village_id'];
                                    $car_access_record['car_number'] = $data['car_number'];
                                    $car_access_record['accessType'] = 2;
                                    $car_access_record['coupon_id'] = 0;
                                    $car_access_record['park_time'] =$data['park_time']*60 ;
                                    $car_access_record['total'] =$data['price'];
                                    $car_access_record['accessTime'] = $now_time;
                                    $car_access_record['exception_type'] = 2;
                                    $car_access_record['accessMode'] = 7;
                                    $car_access_record['park_sys_type'] = 'D3';
                                    $car_access_record['is_out'] = 1;
                                    $car_access_record['park_id'] = $passage_info['village_id'];
                                    $car_access_record['park_name'] = $village_info['village_name']?$village_info['village_name']:'';
                                    $car_access_record['pay_type'] ='cash';
                                    $car_access_record['update_time'] = $now_time;
                                    $car_access_record['trade_no'] = time() . rand(10, 99) . sprintf("%08d", $passage_info['village_id']);
                                    if (isset($insert_id)) {
                                        $car_access_record['from_id'] = $insert_id;
                                    }
                                    fdump_api([$car_access_record],'open_gate_0519',1);
                                    $record_id = $db_house_village_car_access_record->addOne($car_access_record);

                            }
                        }else{
                            $out_data = [];
                            $out_data['car_number'] = $data['car_number'];
                            $out_data['out_time'] = $now_time;
                            $out_data['park_id'] = $passage_info['village_id'];
                            $out_data['pay_type'] = 'cash';
                            $out_data['total'] = $data['price'];
                            $starttime = time() - 30;
                            $endtime = time() + 30;
                            $park_where = [
                                ['car_number', '=', $data['car_number']],
                                ['park_id', '=', $passage_info['village_id']],
                                ['out_time', '>=', $starttime],
                                ['out_time', '<=', $endtime],
                            ];
                            fdump_api([$park_where,$out_data],'open_gate_0519',1);
                            $park_info_car = $db_out_park->getOne($park_where);
                            //写入车辆入场表
                            if (empty($park_info_car)) {
                                $insert_id= $db_out_park->insertOne($out_data);
                            }
                            $car_access_record['business_type'] = 0;
                            $car_access_record['business_id'] = $passage_info['village_id'];
                            $car_access_record['car_number'] = $data['car_number'];
                            $car_access_record['accessType'] = 2;
                            $car_access_record['coupon_id'] = 0;
                            $car_access_record['park_time'] =$data['park_time']*60 ;
                            $car_access_record['total'] =$data['price'];
                            $car_access_record['accessTime'] = $now_time;
                            $car_access_record['exception_type'] = 2;
                            $car_access_record['accessMode'] = 7;
                            $car_access_record['park_sys_type'] = 'D3';
                            $car_access_record['is_out'] = 1;
                            $car_access_record['park_id'] = $passage_info['village_id'];
                            $car_access_record['park_name'] = $village_info['village_name']?$village_info['village_name']:'';
                            $car_access_record['pay_type'] ='cash';
                            $car_access_record['update_time'] = $now_time;
                            $car_access_record['trade_no'] = time() . rand(10, 99) . sprintf("%08d", $passage_info['village_id']);
                            if (isset($insert_id)) {
                                $car_access_record['from_id'] = $insert_id;
                            }
                            fdump_api([$car_access_record],'open_gate_0519',1);
                            $record_id = $db_house_village_car_access_record->addOne($car_access_record);
                        }

                        $park_log_data = [];
                        $park_log_data['open_type'] = 3;
                        $park_log_data['channel_id'] = $passage_info['device_number'];
                        $park_log_data['park_type'] = $passage_info['passage_direction']==1?1:2;
                        $park_log_data['add_time'] = time();
                        $res=$db_park_open_log->add($park_log_data);
                        return $res;
                    }
                    $start_time=time() - 300;
                    $end_time=time() + 150;
                    $where=[
                        ['park_type','=',2],
                        ['channel_id','=',$passage_info['device_number']],
                        ['add_time','>=',$start_time],
                        ['add_time','<=',$end_time],
                    ];

                }
                $log_info=$db_park_plateresult_log->get_one($where);
                $park_log_data = [];
                $park_log_data['open_type'] = 3;
                if (!empty($log_info)) {
                    $park_log_data['car_number'] = $log_info['car_number'];
                    $park_log_data['channel_id'] = $log_info['channel_id'];
                    $park_log_data['park_type'] = $log_info['park_type'];
                    $park_log_data['add_time'] = time();
                }else{
                    $park_log_data['channel_id'] = $passage_info['device_number'];
                    $park_log_data['park_type'] = $passage_info['passage_direction']==1?1:2;
                    $park_log_data['add_time'] = time();
                }

                $res=$db_park_open_log->add($park_log_data);
                fdump_api([$res,$park_log_data],'open_gate_list_0519',1);
            }
        }
        return $res;
    }


    public function getPositionLists($data,$page=0){
        $db_house_village_parking_position=new HouseVillageParkingPosition();
        $list=$db_house_village_parking_position->getList(['garage_id'=>$data['garage_id'],'position_pattern'=>1],'position_id,position_num', $page);
        return $list;
    }

    /**
     * 查询车辆缴费列表
     * @author:zhubaodi
     * @date_time: 2022/5/17 10:55
     */
    public function getOrderList($data){
        $db_house_new_pay_order=new HouseNewPayOrder();
        $where=[
            'uid'=>$data['uid'],
            'village_id'=>$data['village_id'],
            'order_type'=>'park_new',
            'is_paid'=>1,
        ];
        $list=$db_house_new_pay_order->getPayLists($where,'order_id,uid,village_id,order_type,pay_money,pay_time,car_type,car_number',$data['page'],$data['limit']);
        $count=$db_house_new_pay_order->getPayCount($where);
        if (!empty($list)){
            $list=$list->toArray();
        }else{
            $list=[];
        }
        if (!empty($list)){
            foreach ($list as &$v){
                $v['pay_time']=date('Y-m-d H:i:s',$v['pay_time']);
                if ($v['car_type']=='stored_type'){
                    $v['pay_car_type']='停车卡储值';
                }elseif ($v['car_type']=='temporary_type'){
                    $v['pay_car_type']='临时车缴费';
                }elseif ($v['car_type']=='month_type'){
                    $v['pay_car_type']='月租车充值';
                }
            }
        }
        $res['list']=$list;
        $res['count']=$count;
        return $res;
    }

    /**
     * 查询车辆缴费列表
     * @author:zhubaodi
     * @date_time: 2022/5/17 10:55
     */
    public function getOrderDetail($data){
        $db_house_new_pay_order=new HouseNewPayOrder();
        $db_house_village=new HouseVillage();
        $db_in_park=new InPark();
        $where=[
            'uid'=>$data['uid'],
            'village_id'=>$data['village_id'],
            'order_id'=>$data['order_id'],
            'order_type'=>'park_new',
            'is_paid'=>1,
        ];
        $info=$db_house_new_pay_order->get_one($where,'order_id,uid,village_id,order_type,total_money,pay_money,pay_time,car_type,car_number');
        $village_name=$db_house_village->getOne($data['village_id'],'village_name');
       if (empty($info)){
           throw new \think\Exception("订单数据不存在");
       }
        if ($info['car_type']=='stored_type'){
            $info['pay_car_type']='停车卡储值';
        }elseif ($info['car_type']=='temporary_type'){
            $info['pay_car_type']='临时车缴费';
        }elseif ($info['car_type']=='month_type'){
            $info['pay_car_type']='月租车充值';
        }
        $info['pay_time']=date('Y-m-d H:i:s',$info['pay_time']);
        $list = [];
        $list[]=array(
            'title'=>'订单编号',
            'val'=>$info['order_id']
        );
        $list[]=array(
            'title'=>'小区名称',
            'val'=>$village_name['village_name']
        );
        $list[]=array(
            'title'=>'车牌号',
            'val'=>$info['car_number']
        );
        $list[]=array(
            'title'=>'缴费类型',
            'val'=>$info['pay_car_type']
        );

        $list[]=array(
            'title'=>'支付时间',
            'val'=>$info['pay_time']
        );
        if ($info['car_type']=='temporary_type'){
            $in_park_info=$db_in_park->getOne(['pay_order_id'=>$info['order_id'],'car_number'=>$info['car_number']]);
            $parkTime=0;
            $in_time='--';
            if (!empty($in_park_info)){
                $in_time=$in_park_info['in_time'];
                $park_time=$in_park_info['out_time']-$in_park_info['in_time'];
                if ($park_time>1){
                    $h=intval($park_time/3600);
                    $i=intval(($park_time-3600*$h)-60);
                    $s=$park_time-3600*$h-60*$i;
                    $parkTime=$h.'小时'.$i.'分钟'.$s.'秒';
                }
            }
            $list[]=array(
                'title'=>'入场时间',
                'val'=>$in_time
            );
            $list[]=array(
                'title'=>'停车时长',
                'val'=>$parkTime
            );
            $list[]=array(
                'title'=>'应付金额',
                'val'=>'￥'.$info['total_money']
            );
            $list[]=array(
                'title'=>'停车优惠券',
                'val'=>'￥0.00'
            );
        }else{
            $list[]=array(
                'title'=>'应付金额',
                'val'=>'￥'.$info['total_money']
            );
        }
        $list[]=array(
            'title'=>'实付金额',
            'val'=>'￥'.$info['pay_money']
        );

        return ['list'=>$list];
    }

    /**
     * D3一键同步白名单
     * @author:zhubaodi
     * @date_time: 2022/6/25 14:21
     */
    public function allAddParkWhite($village_id){
        $db_house_village_parking_car=new HouseVillageParkingCar();
        if (!empty($village_id)){
            $where=[
                ['village_id','=',$village_id],
                ['end_time','>',time()],
            ];
            $car_list=$db_house_village_parking_car->getHouseVillageParkingCarLists($where,'car_id,village_id,province,car_number,end_time,start_time',0);
            if (!empty($car_list)){
                $car_list=$car_list->toArray();
            }
            if (!empty($car_list)){
                foreach ($car_list as $value){
                    $arr=[];
                    $arr['village_id']=$village_id;
                    $arr['car_number']=$value['province'].$value['car_number'];
                    (new HouseVillageParkingService())->addWhitelist($arr);
                }
                return true;
            }
        }
        return false;
    }
    //删除记录
    public function delRecordCar($whereArr=array()){
        if(empty($whereArr)){
            return ['err_code'=>1,'msg'=>'where data empty'];
        }
        $db_house_village_car_access_record=new HouseVillageCarAccessRecord();
        $accessRecordObj=$db_house_village_car_access_record->getOne($whereArr);
        if(!empty($accessRecordObj) && !$accessRecordObj->isEmpty()){
            $tmpAccessRecord=$accessRecordObj->toArray();
            if(empty($tmpAccessRecord) || ($tmpAccessRecord['del_time']>0)){
                return ['err_code'=>0,'msg'=>'is del time of '.$tmpAccessRecord['del_time']];
            }else{
                $del_time=time();
                $db_house_village_car_access_record->saveOne($whereArr,['del_time'=>$del_time]);
                if(!empty($tmpAccessRecord['order_id'])){
                    $tmpWhereArr=array();
                    $tmpWhereArr['order_id']=$tmpAccessRecord['order_id'];
                    $tmpWhereArr['park_id']=$tmpAccessRecord['park_id'];
                    if($tmpAccessRecord['accessType']==1){
                        $tmpWhereArr['accessType']=2;
                    }elseif($tmpAccessRecord['accessType']==2){
                        $tmpWhereArr['accessType']=1;
                    }
                    if(!empty($tmpAccessRecord['car_id'])){
                        $tmpWhereArr['car_id']=$tmpAccessRecord['car_id'];
                    }
                    $db_house_village_car_access_record->saveOne($tmpWhereArr,['del_time'=>$del_time]);
                }
                if($tmpAccessRecord['from_id']>0 && $tmpAccessRecord['accessType']==1){
                    $db_in_park=new InPark();
                    $db_in_park->saveOne(['id'=>$tmpAccessRecord['from_id']],['del_time'=>$del_time]);
                }elseif($tmpAccessRecord['from_id']>0 && $tmpAccessRecord['accessType']==2){
                    $db_out_park=new OutPark();
                    $db_out_park->saveOne(['id'=>$tmpAccessRecord['from_id']],['del_time'=>$del_time]);
                }
            }
            return ['err_code'=>0,'msg'=>'del time of '.$del_time];
        }
        return ['err_code'=>1,'msg'=>'no data option'];
    }

    public function test(){
        $db_house_village_car_access_record=new HouseVillageCarAccessRecord();
        $car_access_record=[
            'accessBigImage' => '/upload/park_log/20220523/6337f49c-2e9e2f8d/20220523095019_image_big_川RM0678.jpg',
            'channel_id' => 54,
            'channel_number' => 2,
            'channel_name' => '天悦府一期地下入口',
            'business_type' => 0,
            'business_id' => 33,
            'car_number' => '川RM0678',
            'accessType' => 1,
            'accessTime' => 1653270619,
            'accessMode' => 9,
            'park_sys_type' => 'D3',
            'user_name' => '',
            'user_phone' => '',
            'is_out' => 0,
            'park_id' => 33,
            'park_name' => '天悦府一期',
            'order_id' => '20220523095019238',
            'update_time' => 1653270619,
        ];
        $record_id = $db_house_village_car_access_record->addOne($car_access_record);
        return $record_id;
    }
}