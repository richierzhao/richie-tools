<?php
/**
 * Created by PhpStorm.
 * Author: zhubaodi
 * Date Time: 2022/3/16 17:02
 */

namespace app\community\controller\common;


use app\community\controller\CommunityBaseController;
use app\community\model\service\HouseMeterService;
use app\community\model\service\HouseVillageParkingService;
use app\community\model\service\Park\D3ShowScreenService;

class ParkController extends CommunityBaseController
{
    /**
     * D3停车系统轮询心跳
     */
    public function receivedeviceinfo()
    {
       // fdump_api(['轮询心跳',$_GET,$_POST],'devicema111111',true);
        if (!empty($_POST)){
            $service_house_village_service=new HouseVillageParkingService();
            $parkShowScreen=new D3ShowScreenService();
            try {
                $res=$service_house_village_service->open_gate($_POST);
            }catch (\Exception $e){
                $txt=$e->getMessage();
                fdump_api(['推送车牌识别结果'=>$e,$e->getMessage()],'receiveinfo',true);
                $zz=$parkShowScreen->showVoiceTxt($txt,1,'01');
                $base64DataText = $parkShowScreen->translation($zz);
                $base64DataTextLength = strlen($base64DataText);
                $serialData[] = [
                    'serialChannel' => 0,
                    'data' => $base64DataText,
                    'dataLen' => $base64DataTextLength,
                ];
                $return  = [
                    'Response_AlarmInfoPlate' => [
                        'serialData' => $serialData,
                        'info' => '',
                        'content' => '',
                        'is_pay' => '',
                    ],
                ];
                $msg = json_encode($return,JSON_UNESCAPED_UNICODE);
                //    print_r($msg);exit;
                fdump_api(['获取推送的解析$msg'=>$msg,'txt' =>$txt,'zz' =>$zz,'base64DataText' =>$base64DataText,'return' =>$return],'showscreen_2_1',true);
                echo $msg;exit();
            }
           // fdump_api(['推送车牌识别结果'=>$res,gettype($res)],'devicement1',true);
            $serialData=[];
            $white_list_operate=[];
            if ($res['data']==true){
                if (empty($res['showscreen'])&&(!isset($res['white_list'])||empty($res['white_list']))){
                    fdump_api(['推送车牌识别结果'=>$res],'deviceman1',true);
                    echo '{"Response_AlarmInfoPlate":{"info":"ok","content":"OK111","is_pay":"true"}}';
                    exit;
                }else{
                //     $txt='停车测试';
                    if ($res['showscreen']['content_type']==1){
                        $txt=$res['showscreen']['content'];
                        $zz=$parkShowScreen->showVoiceTxt($txt,$res['showscreen']['screen_row'],$res['showscreen']['serial']);
                        $base64DataText = $parkShowScreen->translation($zz);
                        $base64DataTextLength = strlen($base64DataText);
                        $serialData[] = [
                            'serialChannel' => 0,
                            'data' => $base64DataText,
                            'dataLen' => $base64DataTextLength,
                        ];
                    }
                    if ($res['showscreen']['content_type']==2){
                        $txt=$res['showscreen'];
                        $zz=$parkShowScreen->showVoice($txt,'01');
                        $base64DataText = $parkShowScreen->translation($zz);
                        $base64DataTextLength = strlen($base64DataText);
                        $serialData[] = [
                            'serialChannel' => 0,
                            'data' => $base64DataText,
                            'dataLen' => $base64DataTextLength,
                        ];
                    }
                    if (isset($res['white_list'])&&!empty($res['white_list'])){
                        $operate_type=$res['white_list']['operate_type'];//操作类型(0:增加，1：删除)
                        //白名单数组：单次操作，最大支持 5 条
                        $white_list_data[]=[
                            'plate'=>$res['white_list']['car_number'],//车牌号
                            'enable'=>1,//当前名单是否有效（0：无效， 1,：有效）
                            'need_alarm'=>$res['white_list']['need_alarm'],//当前名单是否为黑名单（0：否，1：黑名单）
                            'enable_time'=>date('Y-m-d H:s:i',$res['white_list']['start_time']),//当前名单生效时间，如：2018-01-01 11:11:11
                            'overdue_time'=>date('Y-m-d H:s:i',$res['white_list']['end_time']),//当前名单过期时间，如：2018-01-01 11:11:11
                        ];
                        $white_list_operate=[
                            'operate_type'=>$operate_type,
                            'white_list_data'=>$white_list_data,
                        ];
                    }
                    $return  = [
                        'Response_AlarmInfoPlate' => [
                            'serialData' => $serialData,
                            'white_list_operate' => $white_list_operate,
                            'info' => 'ok',
                            'content' => 'OK111',
                            'is_pay' => 'true',
                        ],
                    ];
                    $msg = json_encode($return,JSON_UNESCAPED_UNICODE);
                 //    print_r($msg);exit;
                    fdump_api(['获取推送的解析$msg'=>$msg,'txt' =>$txt,'zz' =>$zz,'base64DataText' =>$base64DataText,'return' =>$return],'showscreen_1',true);
                    echo $msg;exit();
                }

            }else{
                fdump_api(['推送车牌识别结果',$res['showscreen']],'showscreen_12',true);
                if (empty($res['showscreen'])&&(!isset($res['white_list'])||empty($res['white_list']))){
                    fdump_api(['推送车牌识别结果'=>$res],'deviceman1',true);
                    echo json_encode(['code' => 200, 'msg' => 'OK']);
                    exit;
                }else{
                    $txt='停车测试';
                    if ($res['showscreen']['content_type']==1){
                        $txt=$res['showscreen']['content'];
                       $zz=$parkShowScreen->showVoiceTxt($txt,$res['showscreen']['screen_row'],$res['showscreen']['serial']);
                        $base64DataText = $parkShowScreen->translation($zz);
                        $base64DataTextLength = strlen($base64DataText);
                        $serialData[] = [
                            'serialChannel' => 0,
                            'data' => $base64DataText,
                            'dataLen' => $base64DataTextLength,
                        ];
                    }
                    if ($res['showscreen']['content_type']==2){
                        $txt=$res['showscreen'];
                        $zz=$parkShowScreen->showVoice($txt,'01');
                        $base64DataText = $parkShowScreen->translation($zz);
                        $base64DataTextLength = strlen($base64DataText);
                        $serialData[] = [
                            'serialChannel' => 0,
                            'data' => $base64DataText,
                            'dataLen' => $base64DataTextLength,
                        ];
                    }
                    if (isset($res['white_list'])&&!empty($res['white_list'])){
                        $operate_type=$res['white_list']['operate_type'];//操作类型(0:增加，1：删除)
                        //白名单数组：单次操作，最大支持 5 条
                        $white_list_data[]=[
                            'plate'=>$res['white_list']['car_number'],//车牌号
                            'enable'=>1,//当前名单是否有效（0：无效， 1,：有效）
                            'need_alarm'=>$res['white_list']['need_alarm'],//当前名单是否为黑名单（0：否，1：黑名单）
                            'enable_time'=>date('Y-m-d H:s:i',$res['white_list']['start_time']),//当前名单生效时间，如：2018-01-01 11:11:11
                            'overdue_time'=>date('Y-m-d H:s:i',$res['white_list']['end_time']),//当前名单过期时间，如：2018-01-01 11:11:11
                        ];
                        $white_list_operate=[
                            'operate_type'=>$operate_type,
                            'white_list_data'=>$white_list_data,
                        ];
                    }
                    $return  = [
                        'Response_AlarmInfoPlate' => [
                            'serialData' => $serialData,
                            'white_list_operate' => $white_list_operate,
                            'info' => '',
                            'content' => '',
                            'is_pay' => '',
                        ],
                    ];
                    $msg = json_encode($return,JSON_UNESCAPED_UNICODE);
                    //    print_r($msg);exit;
                    fdump_api(['获取推送的解析$msg'=>$msg,'txt' =>$txt,'zz' =>$zz,'base64DataText' =>$base64DataText,'return' =>$return],'showscreen_2',true);
                    echo $msg;exit();
                }
            }
        }
        echo json_encode(['code' => 200, 'msg' => 'OK']);
        exit;
    }

    /**
     * D3停车系统推送车牌识别结果
     */
    public function plateresult()
    {
        $data = file_get_contents("php://input");
     //    fdump_api(['获取推送的解析',$data],'showVoice',true);
        if (!empty($data)){
            $data=json_decode($data,true);
            $aa=$data;
            unset($aa['AlarmInfoPlate']['result']['PlateResult']['imageFile']);
            fdump_api(['推送车牌识别结果'=>$aa],'rece1111',true);
            $service_house_village_service=new HouseVillageParkingService();
            try {
                $res=$service_house_village_service->add_park_info($data);
            }catch (\Exception $e){
                $parkShowScreen=new D3ShowScreenService();
                fdump_api(['推送车牌识别结果'=>$e,$e->getMessage()],'receiveinfo',true);
                $txt=$e->getMessage();
                $zz=$parkShowScreen->showVoiceTxt($txt,1,'01');
                $base64DataText = $parkShowScreen->translation($zz);
                $base64DataTextLength = strlen($base64DataText);
                $serialData[] = [
                    'serialChannel' => 0,
                    'data' => $base64DataText,
                    'dataLen' => $base64DataTextLength,
                ];
                $return  = [
                    'Response_AlarmInfoPlate' => [
                        'serialData' => $serialData,
                        'info' => '',
                        'content' => '',
                        'is_pay' => '',
                    ],
                ];
                $msg = json_encode($return,JSON_UNESCAPED_UNICODE);
                //    print_r($msg);exit;
                fdump_api(['获取推送的解析$msg'=>$msg,'txt' =>$txt,'zz' =>$zz,'base64DataText' =>$base64DataText,'return' =>$return],'showscreen_2_2',true);
                echo $msg;exit();
            }
            fdump_api(['推送车牌识别结果'=>$res,gettype($res)],'receiveinfo',true);
            if ($res){
                fdump_api(['推送车牌识别结果'=>$res],'rece',true);
                echo '{"Response_AlarmInfoPlate":{"info":"ok","content":"下发开闸指令","is_pay":"true"}}';
                exit;
            }else{
                echo json_encode(['code' => 200, 'msg' => '访问成功']);
                exit;
            }
        }
/*        $serialData=[];
        $white_list_operate=[];
        $res['white_list']=1;
        if (isset($res['white_list'])&&!empty($res['white_list'])){
            $operate_type=0;//操作类型(0:增加，1：删除)
            //白名单数组：单次操作，最大支持 5 条
            $white_list_data[]=[
                'plate'=>'京AF0236',//车牌号
                'enable'=>1,//当前名单是否有效（0：无效， 1,：有效）
                'need_alarm'=>0,//当前名单是否为黑名单（0：否，1：黑名单）
                'enable_time'=>'2020-01-01 11:11:11',//当前名单生效时间，如：2018-01-01 11:11:11
                'overdue_time'=>'2024-01-01 11:11:11',//当前名单过期时间，如：2018-01-01 11:11:11
            ];
            $white_list_operate=[
                'operate_type'=>$operate_type,
                'white_list_data'=>$white_list_data,
            ];
        }
        $return  = [
            'Response_AlarmInfoPlate' => [
                'serialData' => $serialData,
                'white_list_operate' => $white_list_operate,
                'info' => '',
                'content' => '',
                'is_pay' => '',
            ],
        ];
        $msg = json_encode($return,JSON_UNESCAPED_UNICODE);
        //    print_r($msg);exit;
     //   fdump_api(['获取推送的解析$msg'=>$msg,'txt' =>$txt,'zz' =>$zz,'base64DataText' =>$base64DataText,'return' =>$return],'showscreen_1',true);
        echo $msg;exit();*/
        die;
        $_POST['serialno']='FSDJ436765CBSDJ';
        $parkShowScreen=new D3ShowScreenService();
        $service_house_village_service=new HouseVillageParkingService();
        $res=$service_house_village_service->open_gate($_POST);
        fdump_api(['获取推送的解析',$res],'showVoice',true);
        $txt=$res['showscreen'];
        //$txt='05';
        //  $zz=$parkShowScreen->showVoiceTxt($txt,1,'01');
        $zz=$parkShowScreen->showVoice($txt,'01');
        fdump_api(['获取推送的解析',$res,$zz],'showVoice',true);
        $base64DataText = $parkShowScreen->translation($zz);
        fdump_api(['获取推送的解析',$base64DataText],'showVoice',true);
        $base64DataTextLength = strlen($base64DataText);
        $serialData[] = [
            'serialChannel' => 0,
            'data' => $base64DataText,
            'dataLen' => $base64DataTextLength,
        ];
        $return  = [
            'Response_AlarmInfoPlate' => [
                'serialData' => $serialData,
                'info' => '',
                'content' => '',
                'is_pay' => '',
            ],
        ];
        $msg = json_encode($return,JSON_UNESCAPED_UNICODE);
        echo $msg;exit;
        echo json_encode(['code' => 200, 'msg' => '访问成功']);
        exit;
    }

    /**
     * D3停车系统推送端口触发信息
     */
    public function gio()
    {
        fdump_api(['推送端口触发信息',$_GET,$_POST,file_get_contents("php://input"),json_decode(file_get_contents("php://input"),true)],'gio',true);
        echo json_encode(['code' => 200, 'msg' => '访问成功']);
        exit;
    }

    /**
     * D3停车系统推送串口数据
     */
    public function serial()
    {
        fdump_api(['推送串口数据',$_GET,$_POST,file_get_contents("php://input"),json_decode(file_get_contents("php://input"),true)],'serial',true);
        echo json_encode(['code' => 200, 'msg' => '访问成功']);
        exit;
    }

    public function test(){
        //AA5501640027000C01000100CDA3B3B5B2E2CAD4B167AF
        //AA5501640027000C01000100CDA3B3B5B2E2CAD4B167AF
        $service_D3_show_service=new D3ShowScreenService();
        $txt='停车测试';
        $zz=$service_D3_show_service->showVoiceTxt($txt,1,'01');
        print_r($zz);die;
        fdump_api(['16禁止数据转换',$zz,$txt],'rece1111',true);
        $tt=$service_D3_show_service->translation($zz);
        print_r($tt);
    }
}