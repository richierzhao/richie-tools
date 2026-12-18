<?php
/**
 * 车辆相关
 * @author weili
 * @datetime 2020/8/3
 */

namespace app\community\model\service;

use app\community\model\db\HouseNewChargeTime;
use app\community\model\db\HouseNewPayOrder;
use app\community\model\db\HouseNewPayOrderSummary;
use app\community\model\db\InPark; //进场车辆
use app\community\model\db\OutPark; //入场车辆
use app\community\model\db\HouseVillageParkingPosition; //车位
use app\community\model\db\HouseVillagePayOrder; //停车收费
use app\community\model\db\HouseVillageParkingCar;
use app\community\model\db\ParkPassage; //停车收费
class ParkService
{
    /**
     * Notes: 社区车辆相关统计
     * @param $village_id
     * @param string $startTime
     * @param string $endTime
     * @return array
     * @author: weili
     * @datetime: 2020/8/4 13:33
     */
    public function parkInfo($property_id,$village_id,$startTime='',$endTime='')
    {
        $dbInPark = new InPark();
        $dbOutPark = new OutPark();
        $dbHouseVillageParkingPosition = new HouseVillageParkingPosition();
        $dbHouseVillagePayOrder = new HouseVillagePayOrder();
        $dbHouseVillageParkingCar = new HouseVillageParkingCar();
        $dbParkPassage = new ParkPassage();          //智慧停车场设备
        $dbChargeTime=new HouseNewChargeTime();
        $dbHouseNewPayOrderSummary = new HouseNewPayOrderSummary();

        $dbHouseNewCashierService=new HouseNewCashierService();
        $dbHouseNewPayOrder = new HouseNewPayOrder();

        //套餐过滤
        $package_content = $this->getOrderPackage($village_id);

        if($startTime){
            $where[] = ['i.in_time','>=',$startTime];
            $map[]=['o.out_time','>=',$startTime];
            $temporaryWhere[] = ['pay_time','>=',$startTime];
        }
        if($endTime){
            $where[] = ['i.in_time','<=',$endTime];
            $map[] = ['o.out_time','<=',$endTime];
            $temporaryWhere[] = ['pay_time','<=',$endTime];
        }
        //套餐过滤
        if(in_array(10,$package_content)) {
            $where[] = ['i.park_id', '=', $village_id];
            $where[] = ['is_out','=',0];
            $inCount = $dbInPark->getParkCount($where);//今日入场车辆

            $map[] = ['o.park_id|i.park_id', '=', $village_id];
//        $map[] = ['i.is_out','<>',0];
//            $outCount = $dbOutPark->getCount($map); //今日出场车辆
            $map[] = ['i.is_out','=',1];
            $outCount = $dbInPark->getParkCount($map); //今日出场车辆
        }
        //车场数据
        $parkDeviceWheres[] = ['village_id','=',$village_id];
        $parkCountStatus = $dbParkPassage->getCount($parkDeviceWheres);
        $positionWhere[] = ['village_id','=',$village_id];
        if($parkCountStatus) {
            $positionWhere[] = ['position_pattern', '=', 1];
        }
        $positionCount = $dbHouseVillageParkingPosition->get_village_park_position_num($positionWhere);//总固定车位

        $ownerWhere[] = ['p.village_id','=',$village_id];
        $ownerWhere[] = ['p.position_pattern','=',1];//固定车位
        $ownerBindCount = $dbHouseVillageParkingPosition->getBindPosition($ownerWhere); //业主绑定车位

        $temWhere[] = ['village_id','=',$village_id];
        $temWhere[] = ['position_pattern','=',1];//固定车位
        $temWhere[] = ['position_type','=',3];
        $temporaryCount = $dbHouseVillageParkingPosition->get_village_park_position_num($temWhere);//临时车位

        //获取已绑定车辆的车位
        $bindCarWhere[] = ['p.village_id','=',$village_id];
        $bindCarWhere[] = ['p.position_pattern','=',1];
        $bindCarCount = $dbHouseVillageParkingPosition->getBindCar($bindCarWhere);

        $carWhere[] = ['park_id','=',$village_id];
        $carWhere[] = ['is_out','=',0];
        $carNumber = $dbInPark->getColumn($carWhere,'car_number');
        $hasWhere[]= ['c.car_number','in',$carNumber];
        $hasWhere[]= ['c.village_id','=',$village_id];
        $hasWhere[] = ['p.position_pattern','=',1];//固定车位
        $hasCount = $dbHouseVillageParkingCar->getCarNum($hasWhere);//进场车辆已绑定车位的车辆


        //已用车位
        $usedWhere[] = ['park_id','=',$village_id];
        $usedWhere[] = ['is_out','=',0];
        $usedCount = $dbInPark->getCount($usedWhere);
//        $usedWhere[] = ['p.village_id','=',$village_id];
//        $usedWhere[] = ['p.position_pattern','=',1];//固定车位
//        $usedWhere[] = ['p.position_type','=',3];
//        $usedWhere[] = ['i.is_out','=',0];
//        $usedCount = $dbHouseVillageParkingPosition->getInPackCount($usedWhere);
        //剩余车位
        $notCount = $usedCount-$hasCount;//进场车辆没有绑定车位的车辆
        $notCount = ($usedCount-$hasCount)?($usedCount-$hasCount):0;//进场车辆没有绑定车位的车辆
        $remain = $positionCount-$bindCarCount-$notCount;
        $remain = $positionCount-$usedCount;
        if($remain<0)//小于0说明车位已满，超出的车辆停的是虚拟车位
        {
            $remain = 0;
        }
        $parkCount = 0;//初始化 本月停车累计收费
        $temporaryMoney = 0; //初始化 当天临时停车累计收费

        $parkWhere=$temporaryWhere=[];
        //套餐过滤
        if(in_array(5,$package_content)) {

            //todo 【新版收费-小区统计停车收费】
            $new_charge_time=$dbChargeTime->get_one(['property_id'=>$property_id]);
            $nowtime = time();
            if (!empty($new_charge_time) && $new_charge_time['take_effect_time'] < $nowtime && $new_charge_time['take_effect_time'] > 1) {
                // 本月停车累计收费
                $sTime = strtotime(date('Y-m-01', time()));
                $eTime = strtotime(date('Y-m-t 23:59:59', time()));
                $parkWhere[] = ['pay_time', '>=', $sTime];
                $parkWhere[] = ['pay_time', '<=', $eTime];
                $parkWhere[] = ['village_id', '=', $village_id];
                $parkWhere[] = ['is_paid', '=', 1];
                $parkWhere[] = ['order_type', '=', 'park'];

                $parkCount=get_number_format($dbHouseNewCashierService->getChargeProjectMoney($parkWhere));

                //当天临时停车累计收费
                $s_Times = strtotime(date('Y-m-d', time()));
                $e_Times = strtotime(date('Y-m-d 23:59:59', time()));
                $temporaryWhere[] = ['pay_time', '>=', $s_Times];
                $temporaryWhere[] = ['pay_time', '<=', $e_Times];
                $temporaryWhere[] = ['village_id', '=', $village_id];
                $temporaryWhere[] = ['is_paid', '=', 1];
                $temporaryWhere[] = ['order_type', '=', 'park'];

                $temporaryMoney=get_number_format($dbHouseNewCashierService->getChargeProjectMoney($temporaryWhere));
            }else{
                $sTime = strtotime(date('Y-m-01', time()));
                $eTime = strtotime(date('Y-m-t 23:59:59', time()));
                $parkWhere[] = ['pay_time', '>=', $sTime];
                $parkWhere[] = ['pay_time', '<=', $eTime];
                $parkWhere[] = ['village_id', '=', $village_id];
                $parkWhere[] = ['order_type', '=', 'park'];
                $parkWhere[] = ['order_status', '=', 1];
                $parkCount = get_number_format($dbHouseVillagePayOrder->sumMoney($parkWhere));//本月停车累计收费

                $s_Times = strtotime(date('Y-m-d', time()));
                $e_Times = strtotime(date('Y-m-d 23:59:59', time()));
                $temporaryWhere[] = ['pay_time', '>=', $s_Times];
                $temporaryWhere[] = ['pay_time', '<=', $e_Times];
                $temporaryWhere[] = ['village_id', '=', $village_id];
                $temporaryWhere[] = ['order_type', '=', 'park'];
                $temporaryMoney = get_number_format($dbHouseVillagePayOrder->sumMoney($temporaryWhere));//当天临时停车累计收费
            }
        }
        //占比
        $proportion = $positionCount?sprintf("%.1f",(($usedCount/$positionCount)*100)).'%':0;
        $data =[
            //'inCount'=>$inCount,//今日入场车辆
            //'outCount'=>$outCount,//今日出场车辆
            'positionCount'=>$positionCount,//总固定车位
            'ownerBindCount'=>$ownerBindCount,//业主绑定车位
            'temporaryCount'=>$temporaryCount,//临时车位
            'usedCount'=>$usedCount,//已用车位
            'remain'=>$remain,//剩余车位
            //'parkCount'=>$parkCount,//本月停车累计收费
            //'temporaryMoney'=>$temporaryMoney,//当天临时停车累计收费
            'proportion'=>$proportion,
        ];
        //套餐过滤
        if(in_array(10,$package_content)) {
            $data['inCount'] = $inCount;//今日入场车辆
            $data['outCount'] = $outCount;//今日出场车辆
        }
        $data['parkCount'] = $parkCount;//本月停车累计收费
        $data['temporaryMoney'] = $temporaryMoney;//当天临时停车累计收费

        $parkCounts = 0;
        //套餐过滤
        if(in_array(10,$package_content)) {
            //智慧停车设备  显示状态
            $parkDeviceWhere[] = ['village_id', '=', $village_id];
            $parkCounts = $dbParkPassage->getCount($parkDeviceWhere);
        }
        if($parkCounts){
            $data['status'] = 1;
        }else{
            $data['status'] = 0;
        }
        return $data;
    }

    /**
     * 车场数据
     * @author lijie
     * @date_time 2020/12/05
     * @param $village_id
     * @param string $startTime
     * @param string $endTime
     * @return array
     */
    public function parkData($property_id,$village_id,$startTime='',$endTime='')
    {
        $dbInPark = new InPark();
        $dbOutPark = new OutPark();
        $dbHouseVillageParkingPosition = new HouseVillageParkingPosition();
        $dbHouseVillagePayOrder = new HouseVillagePayOrder();
        $dbHouseVillageParkingCar = new HouseVillageParkingCar();
        $dbParkPassage = new ParkPassage();          //智慧停车场设备
        $dbChargeTime=new HouseNewChargeTime();
        $dbHouseNewPayOrderSummary = new HouseNewPayOrderSummary();
        $dbHouseNewCashierService=new HouseNewCashierService();
        $dbHouseNewPayOrder = new HouseNewPayOrder();

        if($startTime){
            $where[] = ['in_time','>=',$startTime];
            $map[]=['o.out_time','>=',$startTime];
            $temporaryWhere[] = ['pay_time','>=',$startTime];
        }
        if($endTime){
            $where[] = ['in_time','<=',$endTime];
            $map[] = ['o.out_time','<=',$endTime];
            $temporaryWhere[] = ['pay_time','<=',$endTime];
        }
        $where[] = ['park_id','in',$village_id];
//        $where[] = ['is_out','=',0];
        $inCount = $dbInPark->getCount($where);//今日入场车辆

        $map[] = ['o.park_id|i.park_id','in',$village_id];
//        $map[] = ['i.is_out','<>',0];
        $outCount = $dbOutPark->getCount($map); //今日出场车辆

        //车场数据
        $parkDeviceWheres[] = ['village_id','in',$village_id];
        $parkCountStatus = $dbParkPassage->getCount($parkDeviceWheres);
        $positionWhere[] = ['village_id','in',$village_id];
        if($parkCountStatus) {
            $positionWhere[] = ['position_pattern', '=', 1];
        }
        $positionCount = $dbHouseVillageParkingPosition->get_village_park_position_num($positionWhere);//总固定车位

        $ownerWhere[] = ['p.village_id','in',$village_id];
        $ownerWhere[] = ['p.position_pattern','=',1];//固定车位
        $ownerBindCount = $dbHouseVillageParkingPosition->getBindPosition($ownerWhere); //业主绑定车位

        $temWhere[] = ['village_id','in',$village_id];
        $temWhere[] = ['position_pattern','=',1];//固定车位
        $temWhere[] = ['position_type','=',3];
        $temporaryCount = $dbHouseVillageParkingPosition->get_village_park_position_num($temWhere);//临时车位

        //获取已绑定车辆的车位
        $bindCarWhere[] = ['p.village_id','in',$village_id];
        $bindCarWhere[] = ['p.position_pattern','=',1];
        $bindCarCount = $dbHouseVillageParkingPosition->getBindCar($bindCarWhere);

        $carWhere[] = ['park_id','in',$village_id];
        $carWhere[] = ['is_out','=',0];
        $carNumber = $dbInPark->getColumn($carWhere,'car_number');
        $hasWhere[]= ['c.car_number','in',$carNumber];
        $hasWhere[]= ['c.village_id','in',$village_id];
        $hasWhere[] = ['p.position_pattern','=',1];//固定车位
        $hasCount = $dbHouseVillageParkingCar->getCarNum($hasWhere);//进场车辆已绑定车位的车辆


        //已用车位
        $usedWhere[] = ['park_id','in',$village_id];
        $usedWhere[] = ['is_out','=',0];
        $usedCount = $dbInPark->getCount($usedWhere);
        //剩余车位
        $notCount = $usedCount-$hasCount;//进场车辆没有绑定车位的车辆
        $remain = $positionCount-$bindCarCount-$notCount;
        if($remain<0)//小于0说明车位已满，超出的车辆停的是虚拟车位
        {
            $remain = 0;
        }

        //todo 【新版收费-物业统计停车收费】
        $new_charge_time=$dbChargeTime->get_one(['property_id'=>$property_id]);
        $nowtime = time();
        $parkWhere=$temporaryWhere=[];
        if (!empty($new_charge_time) && $new_charge_time['take_effect_time'] < $nowtime && $new_charge_time['take_effect_time'] > 1) {
            // 本月停车累计收费
            $sTime = strtotime(date('Y-m-01', time()));
            $eTime = strtotime(date('Y-m-t 23:59:59', time()));
            $parkWhere[] = ['pay_time', '>=', $sTime];
            $parkWhere[] = ['pay_time', '<=', $eTime];
            $parkWhere[] = ['property_id', '=', $property_id];
            $parkWhere[] = ['is_paid', '=', 1];
            $parkWhere[] = ['order_type', '=', 'park'];
            $parkCount=get_number_format($dbHouseNewCashierService->getChargeProjectMoney($parkWhere));

            //当天临时停车累计收费
            $s_Times = strtotime(date('Y-m-d', time()));
            $e_Times = strtotime(date('Y-m-d 23:59:59', time()));
            $temporaryWhere[] = ['pay_time', '>=', $s_Times];
            $temporaryWhere[] = ['pay_time', '<=', $e_Times];
            $temporaryWhere[] = ['property_id', '=', $property_id];
            $temporaryWhere[] = ['is_paid', '=', 1];
            $temporaryWhere[] = ['order_type', '=', 'park'];
            $temporaryMoney=get_number_format($dbHouseNewCashierService->getChargeProjectMoney($temporaryWhere));
        }else{
            $sTime =  strtotime(date('Y-m-01', time()));
            $eTime =  strtotime(date('Y-m-t 23:59:59', time()));
            $parkWhere[] = ['pay_time','>=',$sTime];
            $parkWhere[] = ['pay_time','<=',$eTime];
            $parkWhere[] = ['village_id','in',$village_id];
            $parkWhere[] = ['order_type','=','park'];
            $parkWhere[] = ['order_status','=',1];
            $parkCount = get_number_format($dbHouseVillagePayOrder->sumMoney($parkWhere));//本月停车累计收费

            $s_Times =  strtotime(date('Y-m-d', time()));
            $e_Times =  strtotime(date('Y-m-d 23:59:59', time()));
            $temporaryWhere[] = ['pay_time','>=',$s_Times];
            $temporaryWhere[] = ['pay_time','<=',$e_Times];
            $temporaryWhere[] = ['village_id','in',$village_id];
            $temporaryWhere[] = ['order_type','=','park'];
            $temporaryMoney = get_number_format($dbHouseVillagePayOrder->sumMoney($temporaryWhere));//当天临时停车累计收费
        }



        //占比
        $proportion = $positionCount?round(($usedCount/$positionCount)*100,1).'%':0;
        $data =[
            'inCount'=>$inCount,//今日入场车辆
            'outCount'=>$outCount,//今日出场车辆
            'positionCount'=>$positionCount,//总固定车位
            'ownerBindCount'=>$ownerBindCount,//业主绑定车位
            'temporaryCount'=>$temporaryCount,//临时车位
            'usedCount'=>$usedCount,//已用车位
            'remain'=>$remain,//剩余车位
            'parkCount'=>$parkCount,//本月停车累计收费
            'temporaryMoney'=>$temporaryMoney,//当天临时停车累计收费
            'proportion'=>$proportion,
        ];
        //智慧停车设备  显示状态
        $parkDeviceWhere[] = ['village_id','in',$village_id];
        $parkCount = $dbParkPassage->getCount($parkDeviceWhere);
        if($parkCount){
            $data['status'] = 1;
        }else{
            $data['status'] = 0;
        }
        return $data;
    }
    //过滤套餐 2020/11/11 start
    public function getOrderPackage($village_id)
    {
        $servicePackageOrder = new PackageOrderService();
        $dataPackage = $servicePackageOrder->getPropertyOrderPackage('',$village_id);
        if($dataPackage) {
            $dataPackage = $dataPackage->toArray();
            $package_content = $dataPackage['content'];
        }else{
            $package_content = [];
        }
        return $package_content;
    }
    //过滤套餐 2020/11/11 end

    /**
     * 小区车辆进出场记录
     * @author lijie
     * @date_time 2020/01/15
     * @param $where
     * @param bool $field
     * @param $page
     * @param $limit
     * @param string $order
     * @return mixed
     */
    public function getInOutRecord($where,$field=true,$page,$limit,$order='p.id DESC')
    {
        $dbInPark = new InPark();
        $dbOutPark = new OutPark();
        $in_park_list = $dbInPark->getLists($where,'p.car_number,p.in_time as time',$page,$limit,$order,1)->toArray();
        foreach ($in_park_list as $k=>$v){
            $in_park_list[$k]['type'] = '进场';
            $in_park_list[$k]['status'] = '成功';
            $in_park_list[$k]['time_str'] = date('Y-m-d H:i:s',$v['time']);
        }
        $out_park_list = $dbOutPark->getLists($where,'p.car_number,p.out_time as time',$page,$limit,$order,1)->toArray();
        foreach ($out_park_list as $k=>$v){
            $out_park_list[$k]['type'] = '出场';
            $out_park_list[$k]['status'] = '成功';
            $out_park_list[$k]['time_str'] = date('Y-m-d H:i:s',$v['time']);
        }
        $in_park_count = $dbInPark->getCountByVillageId($where);
        $out_park_count = $dbOutPark->getCountByVillageId($where);
        $arr = array_merge($in_park_list,$out_park_list);
        $arr = $this->getRsort($arr,'time');
        $arr = array_slice($arr, ($page-1)*5, 5, true);
        $arr = array_values($arr);
        $data['count'] = $in_park_count+$out_park_count;
        $data['list'] = $arr;
        return $data;
    }

    public function getRsort($list,$field){
        $finishTime = [];
        foreach ($list as $val) {
            $finishTime[] = $val[$field];
        }
        array_multisort($finishTime,SORT_DESC,$list);
        return $list;
    }
    /**
     * 获取进场车辆数量
     * @author lijie
     * @date_time 2020/12/16
     * @param $where
     * @return int
     */
    public function getInParkCount($where)
    {
        $dbInPark = new InPark();
        $count = $dbInPark->getCount($where);
        return $count;
    }

    /**
     * 获取进场车辆数量
     * @author lijie
     * @date_time 2020/12/16
     * @param $where
     * @return int
     */
    public function getOutParkCount($where)
    {
        $dbInPark = new OutPark();
        $count = $dbInPark->getCount($where);
        return $count;
    }
}