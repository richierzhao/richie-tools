<?php
/**
 * Created by PhpStorm.
 * Author: wanziyang
 * Date Time: 2020/5/20 17:02
 */

namespace app\community\model\service;

use app\community\model\db\AccessTokenCommonExpires;
use app\community\model\db\Config;
use app\community\model\db\HouseEnterpriseWxBind;
use app\community\model\db\HouseProperty;
use app\community\model\db\HousePropertyGuide;
use app\community\model\db\VillageQywxGuideAbout;
use app\community\model\service\PackageOrderService;//套餐订单
use app\community\model\service\OrganizationStreetService;
use token\Token;
use think\facade\Request;
class AdminLoginService
{

     public $post_url = 'https://shequ-demo.fastwhale.com.cn/';
  //  public $post_url1 = 'http://www.group.com/';

    public $data_config = [
        'enterprise_wx_corpid' => 'ww21001813f8f04566',// 企业ID
        'enterprise_wx_provider_encodingaeskey' => 'fz25EdB8KQOfHRESfS0wOpuX9P9fvqIbxpxchhctPAn',// 服务商应用 EncodingAESKey
        'enterprise_wx_provider_secret' => 'LWqFKEZT8Qr8aB9lZROhNWvMi-y7N3pZCVlTWdZOM1U',// 服务商应用 Secret
        'enterprise_wx_provider_suiteid' => 'ww8a6a1e593e4df603',//	服务商应用 SuiteID
        'enterprise_wx_provider_token' => 'J2NuWCX9jqm5mPP6Rm',// 服务商应用 Token
        'enterprise_wx_suite_ticket' => 'z3XOFUOpBVkMLyLUQctdbo4p40Kp8fCJa-AeNGKitDlCjHfOlgHb5zdgHBV83G6C',// 服务商应用 suite_ticket

        'service_provider_secret' => '5RVZMJfYofoamEErO8v8Thup0hq_fc-ifiXfWZXRmt8dPIr76dRPQDleU2oImZjn', // 通用开发参数 ProviderSecret 在“服务商管理端-应用管理-通用开发参数中复制ProviderSecret”
        'service_provider_token' => 'DOUrKItAvrzKgCwG6iUNLAcYC', //通用开发参数  Token 在“服务商管理端-应用管理-通用开发参数[编辑]中复制Token”
        'service_provider_encodingaeskey' => 'I2VFA7tH5OFcYcO4YTvpyDbGdQA6ICFvGaNauEJxaHx',// 通用开发参数 EncodingAESKey 在“服务商管理端-应用管理-通用开发参数[编辑]中复制EncodingAESKey”
        'service_template_id' => 'tplb92dc7af6e457e37',// 推广包ID，最长为128个字节。在“服务商管理端-应用管理-推广二维码”，创建的推广码详情可查看。
    ];


    /**
     * 获取后台登录角色
     * @author: wanziyang
     * @date_time: 2020/4/23 11:35
     * @return array
     */
    public function login_role() {
        $role = [
            '3' => '物业总管理员',
            '4' => '物业普通管理员',
            '5' => '小区物业管理人员',
            '9' => '街道/社区',
        ];
        return $role;
    }

    /**
     * 登录接口
     * @author: wanziyang
     * @date_time: 2020/5/21 14:32
     * @param array $data
     * @return \json
     * @throws \think\Exception
     */
    public function login($data) {

        switch($data['login_role']){
            case '1':
            case '9':
            case '11':
                // 街道/社区
                // 用户信息
                $service_area_street = new AreaStreetService();
                if(empty($data['account'])){
                    throw new \think\Exception("账号不能为空，请输入！");
                }
                if(empty($data['pwd'])){
                    throw new \think\Exception("密码不能为空，请输入！");
                }
                $house_area_street = $service_area_street->getAreaStreet(['account'=>$data['account']]);
                if($house_area_street){
                    if($house_area_street['is_open'] == 0){
                        throw new \think\Exception("您被禁止登录！请联系工作人员获得详细帮助！");
                    }
                    $pwd = md5($data['pwd']);

                    if($pwd != $house_area_street['pwd']){
                        throw new \think\Exception("账号或密码错误！");
                    }
                    $log['area_street_id'] = $house_area_street['area_id'];
                    $log['add_time'] = $_SERVER['REQUEST_TIME'];
                    $ip = Request::ip();
                    $log['ip'] = $ip;
                    $extend_info=array('xtype'=>'street','account'=>$data['account']);
                    $log['extend_info']=json_encode($extend_info,JSON_UNESCAPED_UNICODE);
                    $service_area_street->addLoginLog($log);
                    // 生成ticket
                    $ticket = Token::createToken($house_area_street['area_id'],$data['login_role']);
                    $data['ticket'] = $ticket;
                    $data['v20_path'] = "/community/street_community.iframe/street_index";
                    return $data;
                }else{
                    $organizationStreetService=new OrganizationStreetService();
                    $whereArr=array('work_account'=>$data['account'],'area_type'=>0);
                    $street_workers=$organizationStreetService->getMemberDetail($whereArr);
                    if(!empty($street_workers)){
                        if($street_workers['work_status']!=1){
                            throw new \think\Exception("账号状态存在异常！");
                        }
                        $pwd = md5($data['pwd']);
                        if($street_workers['work_passwd']!=$pwd){
                            throw new \think\Exception("账号或密码错误！");
                        }
                        $log['area_street_id'] = $street_workers['area_id'];
                        $log['add_time'] = $_SERVER['REQUEST_TIME'];
                        $ip = Request::ip();
                        $log['ip'] = $ip;
                        $extend_info=array('xtype'=>'street_worker','account'=>$data['account'],'worker_id'=>$street_workers['worker_id']);
                        $log['extend_info']=json_encode($extend_info,JSON_UNESCAPED_UNICODE);
                        $service_area_street->addLoginLog($log);
                        // 生成ticket
                        $iddstr=$street_workers['area_id'].'_'.$street_workers['worker_id'];
                        $ticket = Token::createToken($iddstr,$data['login_role']);
                        $data['ticket'] = $ticket;
                        $data['v20_path'] = "/community/street_community.iframe/street_index";
                        return $data;
                    }else{
                        throw new \think\Exception("账号不存在！请联系工作人员添加！");
                    }
                }
                break;
            case '3':
                // 物业总管理员
                // 用户信息
                $serviceHouseProperty = new HousePropertyService();
                $infoHouseProperty = $serviceHouseProperty->getFind(['account'=>$data['account']]);
                if($infoHouseProperty) {
                    $infoHouseProperty['login_identify'] = 1;
                }
                if(!$infoHouseProperty) {
//                    throw new \think\Exception("账号不存在");//
                    throw new \think\Exception("账号或密码错误");
                }else{
                    if($infoHouseProperty['status'] == 2){
                        throw new \think\Exception("您被禁止登录！请联系工作人员获得详细帮助！");
                    }elseif ($infoHouseProperty['status'] == 3){
                        throw new \think\Exception("您的账号正在审核中！请联系工作人员获得详细帮助！");
                    }elseif ($infoHouseProperty['status'] == 4){
                        throw new \think\Exception("您的账号审核未通过！请联系工作人员获得详细帮助！");
                    }
                    $pwd = md5($data['pwd']);
                    if($pwd != $infoHouseProperty['password']){
                        throw new \think\Exception("账号或密码错误！");
                    }

                    //判断套餐是否过期 start  2020/8/18
                    $servicePackageOrder =new PackageOrderService();
                    $returnInfo = $servicePackageOrder->judgeOrderEmploy($infoHouseProperty['id']);
                    if($returnInfo['code'] == 2){
                        $data['is_err'] = 1;
                        $data['err_msg'] = $returnInfo['msg'];
//                        throw new \think\Exception($returnInfo['msg']."！");
                    }elseif ($returnInfo['code'] == 3){
                        $data['is_err'] = 1;
                        $data['err_msg'] = $returnInfo['msg'];
//                        throw new \think\Exception($returnInfo['msg']."！");
                    } else {
                        $data['is_err'] = 0;
                        $data['err_msg'] = '';
                    }
                    //判断套餐是否过期 end 2020/8/18

                    $dataProperty['last_time'] = time();
                    $serviceHouseProperty->editData(['id'=>$infoHouseProperty['id']],$dataProperty);
                    //生成token
                    $ticket = Token::createToken($infoHouseProperty['id'],$data['login_role']);
                    $data['ticket'] = $ticket;
                    $where_property_guide = [];
                    $where_property_guide[] = ['property_id','=',  $infoHouseProperty['id']];
                    $db_house_property_guide = new HousePropertyGuide();
                    $property_guide = $db_house_property_guide->getOne($where_property_guide);
                    if (!empty($property_guide)) {
                        $property_guide = $property_guide->toArray();
                    }
                    if (empty($property_guide) || !isset($property_guide['complete_config']) || $property_guide['complete_config']!=1) {
                        // 没有引导页内容或者引导未完成 均跳转
                        $jump_url = cfg('site_url').'/v20/public/platform/#/property/property/Step';
                        $jump_path = "/property/property/Step";
                        $data['jump_url'] = $jump_url;
                        $data['jump_path'] = $jump_path;
                    }
                    if(isset($data['is_err']) && $data['is_err']) {
                        $data['v20_path'] = "/property/property/package/LoginPackagesBuy";
                    } else {
                        $data['v20_path'] = "/property/property.iframe/property_index";
                    }
                    return $data;
                }
                //throw new \think\Exception("暂不支持该身份登录");
                break;
            case '4':
                // 物业普通管理员
                // 用户信息
                $servicePropertyAdmin = new PropertyAdminService();
                $serviceHouseProperty = new HousePropertyService();
                $infoPropertyAdmin = $servicePropertyAdmin->getFind(['account'=>$data['account']]);
                if($infoPropertyAdmin) {
                    $pwd = md5($data['pwd']);
                    if($pwd != $infoPropertyAdmin['pwd']){
                        throw new \think\Exception("账号或密码错误");
                    }

                    //判断套餐是否过期 start  2020/8/18
                    $servicePackageOrder =new PackageOrderService();
                    $returnInfo = $servicePackageOrder->judgeOrderEmploy($infoPropertyAdmin['property_id']);
                    if($returnInfo['code'] == 2){
                        $data['is_err'] = 1;
                        $data['err_msg'] = $returnInfo['msg'];
//                        throw new \think\Exception($returnInfo['msg']."！");
                    }elseif ($returnInfo['code'] == 3){
                        $data['is_err'] = 1;
                        $data['err_msg'] = $returnInfo['msg'];
//                        throw new \think\Exception($returnInfo['msg']."！");
                    } else {
                        $data['is_err'] = 0;
                        $data['err_msg'] = '';
                    }
                    //判断套餐是否过期 end 2020/8/18

                    $dataHouse = [];
                    $where[] = ['id','=',$infoPropertyAdmin['id']];
                    $dataHouse['login_count'] = $infoPropertyAdmin['login_count'] + 1;
                    $dataHouse['last_ip'] =  Request::ip();
                    $dataHouse['last_time'] = time();
                    //登录后存相关数据
                    $result = $servicePropertyAdmin->editData($where,$dataHouse);
                    if($result) {
                        //权限
                        $dataHouse['menus'] = explode(',',$infoPropertyAdmin['menus']);
                        $houseProperty = $serviceHouseProperty->getFind(['id'=>$infoPropertyAdmin['property_id']]);

                        $houseProperty['login_identify'] = 2;
                        //生成token
                        $ticket = Token::createToken($infoPropertyAdmin['id'],$data['login_role']);
                        $data['ticket'] = $ticket;
                        $where_property_guide = [];
                        $where_property_guide[] = ['property_id','=',  $infoPropertyAdmin['property_id']];
                        $db_house_property_guide = new HousePropertyGuide();
                        $property_guide = $db_house_property_guide->getOne($where_property_guide);
                        if (!empty($property_guide)) {
                            $property_guide = $property_guide->toArray();
                        }
                        if (empty($property_guide) || !isset($property_guide['complete_config']) || $property_guide['complete_config']!=1) {
                            // 没有引导页内容或者引导未完成 均跳转
                            $jump_url = cfg('site_url').'/v20/public/platform/#/property/property/Step';
                            $jump_path = "/property/property/Step";
                            $data['jump_url'] = $jump_url;
                            $data['jump_path'] = $jump_path;
                        }
                        if(isset($data['is_err']) && $data['is_err']) {
                            $data['v20_path'] = "/property/property/package/LoginPackagesBuy";
                        } else {
                            $data['v20_path'] = "/property/property.iframe/property_index";
                        }
                        return $data;
                    }else{
                        throw new \think\Exception("登录信息保存失败,请重试！");
                    }

                }else{
                    throw new \think\Exception("账号不存在");
                }
                //throw new \think\Exception("暂不支持该身份登录");
                break;
            case '5':
                // 小区工作人员
                // 用户信息
                $serviceHouseVillage = new HouseVillageService();
                $serviceHouseAdmin = new HouseAdminService();
                $serviceHouseProperty = new HousePropertyService();
                $infoHouseAdmin = $serviceHouseAdmin->getFind(['account'=>$data['account']]);
                if(!$infoHouseAdmin) {
                    throw new \think\Exception("账号或密码错误");
                }
                if ($infoHouseAdmin['status'] != 1) {
                    throw new \think\Exception("用户已禁止！");
                }
                $pwd = md5($data['pwd']);
                if($pwd != $infoHouseAdmin['pwd']){
                    throw new \think\Exception("账号或密码错误！");
                }
                $nowHouse = $serviceHouseVillage->getHouseVillage($infoHouseAdmin['village_id']);
                if($nowHouse['status'] == 2){
                    throw new \think\Exception("该小区已被禁止,请联系工作人员！");
                }

                //判断套餐是否过期 start  2020/8/18
                $servicePackageOrder =new PackageOrderService();
                $returnInfo = $servicePackageOrder->judgeOrderEmploy($nowHouse['property_id']);
                if($returnInfo['code'] == 2){
                    $data['is_err'] = 1;
                    $data['err_msg'] = $returnInfo['msg'];
//                        throw new \think\Exception($returnInfo['msg']."！");
                }elseif ($returnInfo['code'] == 3){
                    $data['is_err'] = 1;
                    $data['err_msg'] = $returnInfo['msg'];
//                        throw new \think\Exception($returnInfo['msg']."！");
                } else {
                    $data['is_err'] = 0;
                    $data['err_msg'] = '';
                }
                $infoHouseAdmin['property_id'] = $nowHouse['property_id'];
                //判断套餐是否过期 end 2020/8/18
                $dataHouse = [];
                $where[] = ['id','=',$infoHouseAdmin['id']];
                $dataHouse['login_count'] = $infoHouseAdmin['login_count'] + 1;
                $dataHouse['last_ip'] = Request::ip();
                $dataHouse['last_time'] = time();
                $nowHouse['menus'] = explode(',', $infoHouseAdmin['menus']);
                $nowHouse['user_name'] = $infoHouseAdmin['realname'] ? $infoHouseAdmin['realname'] : $infoHouseAdmin['account'];
                $nowHouse['role_id'] = $infoHouseAdmin['id'];

                //判断社区是否到期
//                    if (isset($nowHouse['expiration_time']) && $nowHouse['expiration_time'] && $nowHouse['expiration_time']<time()) {
//                        throw new \think\Exception("该小区已到期，请联系管理员！");
//                    }
                if($serviceHouseAdmin->editData($where,$dataHouse)){
                    $houseProperty = $serviceHouseProperty->getFind(['account'=>$nowHouse['property_id']]);
                    $nowHouse['login_village'] = 3;
                    $ticket = Token::createToken($infoHouseAdmin['id'],$data['login_role']);
                    $data['ticket'] = $ticket;
                    $systemMenuService = new VillageMenuService();
                    $systemMenu = $systemMenuService->formartMenuList([],$infoHouseAdmin);
                    fdump($systemMenu,'$systemMenu');
                    if (!empty($systemMenu)) {
                        $pid = 0;
                        foreach ($systemMenu as $menu) {
                            if (isset($menu['path']) && $menu['path'] && isset($menu['parentId']) && 0==$menu['parentId'] && isset($menu['meta']) && isset($menu['meta']['title']) && '首页'==$menu['meta']['title']) {
                                $data['v20_path'] = $menu['path'];
                                break;
                            } elseif (isset($menu['component']) && 'RouteView'==$menu['component']) {
                                if (!$pid) {
                                    $pid = $menu['id'];
                                } elseif (isset($menu['parentId']) && $menu['parentId'] && $pid && $menu['parentId']==$pid) {
                                    $pid = $menu['id'];
                                }
                                continue;
                            } elseif (isset($menu['parentId']) && $menu['parentId']  && $menu['parentId']==$pid && isset($menu['path']) && $menu['path']) {
                                $data['v20_path'] = $menu['path'];
                                break;
                            }
                        }
                    } else {
                        throw new \think\Exception("当前登录身份没有任何目录查看权限！");
                    }
                    return $data;
                }else{
                    throw new \think\Exception("登录信息保存失败,请重试！");
                }
                break;
            default:
                throw new \think\Exception("请选择正确身份登录");
                break;
        }
    }


    /**
     * 组装数据
     * @author: wanziyang
     * @date_time: 2020/5/21 14:08
     * @param array $adminUser
     * @param integer $login_role
     * @return array
     */
    public function formatUserData($adminUser,$login_role=1) {
        if (!$adminUser) {
            return [];
        }
        switch($login_role){
            case '1':
            case '9':
            case '11':
                // 获得用户信息
                $name = $adminUser['area_name'];
                $id = 'street';
                $role_name = '街道/社区';
                break;
            case '3':
                // 物业总管理员
                $name = $adminUser['property_name'];
                $id = 'houseProperty';
                $role_name = '物业总管理员';
                break;
            case '4':
                // 物业普通管理员
                $name = $adminUser['realname'] ? $adminUser['realname'] : $adminUser['account'];
                $id = 'propertyAdmin';
                $role_name = '物业普通管理员';
                break;
            case '5':
                // 小区工作人员
                // 用户信息
                $name = $adminUser['realname'] ? $adminUser['realname'] : $adminUser['account'];
                $id = 'houseAdmin';
                $role_name = '小区工作人员';
                break;
            case '6':
                // 小区超级管理员-系统后台直接进入
                $name = $adminUser['village_name'].'【系统进入】';
                $id = 'houseAdmin';
                $role_name = '小区超级管理员';
                break;
            case '7':
                // 小区超级管理员-物业后台直接进入
                $name = $adminUser['village_name'].'【物业进入】';
                $id = 'houseAdmin';
                $role_name = '小区超级管理员';
                break;
            case '12':
                // 小区工作人员-物业普通管理員后台直接进入
                $name = $adminUser['village_name'].'【物业进入】';
                $id = 'houseAdmin';
                $role_name = '小区超级管理员';
                break;
            case '8':
                // 物业总管理员-系统后台直接进入
                $name = $adminUser['property_name'].'【系统进入】';
                $id = 'houseProperty';
                $role_name = '物业总管理员';
                break;
            case '61':
                // 物业总管理员-系统后台直接进入
                $name = $adminUser['property_name'].'【企业微信授权】';
                $id = 'houseProperty';
                $role_name = '物业总管理员';
                break;
            default:
                $user = [];
                break;
        }
        $login_name=$name;
        if(in_array($login_role,[1,3,4,5])){
            $login_name='您好，'.$login_name;
        }
        $returnArr = [];
        $returnArr['name'] = $name;
        $returnArr['login_name'] = $login_name;
        $returnArr['role'] = [];
        $returnArr['role']['id'] = $id;
        $returnArr['role']['name'] = $role_name;
        $returnArr['role']['permissions'][] = [
            'permissionId' => 'system', // 菜单的权限标识
            // 'actions' => null, // 该菜单下的所有按钮集合,可不传
            'actionEntitySet' => [ // 本用户能看见和操作的按钮
                [
                    'action' => 'query',
                    'describe' => '查询',
                    'defaultCheck' => true
                ],
                [
                    'action' => 'add',
                    'describe' => '新增',
                    'defaultCheck' => false
                ],
                [
                    'action' => 'delete',
                    'describe' => '删除',
                    'defaultCheck' => false
                ],
                [
                    'action' => 'edit',
                    'describe' => '修改',
                    'defaultCheck' => false
                ],
                [
                    'action' => 'enable',
                    'describe' => '是否禁用',
                    'defaultCheck' => false
                ],
            ]
        ];

        return $returnArr;
    }

    /**
     * 企业微信注册
     * @author:zhubaodi
     * @date_time: 2021/7/29 10:30
     */
    public function qyRegister($property_id=0,$qyRegisterId=0,$business_type='property'){
        $service_provider_common_set = cfg('service_provider_common_set');
        $db_village_qywx_guide_about = new VillageQywxGuideAbout();
        if (1==$service_provider_common_set) {
            $provider_secret = cfg('service_provider_secret');
            $corpid = cfg('enterprise_wx_corpid');
            $template_id = cfg('service_template_id');
            if (empty($corpid)) {
                fdump_api(['qyRegister-line请配置企业微信ID:'.__LINE__, $property_id,$qyRegisterId,$business_type],'qyweixin/qyRegisterErrLog',1);
                return array('errcode' => 1001, 'errmsg' => '请配置企业微信ID');
            }
            if (empty($provider_secret)) {
                fdump_api(['qyRegister-line请配置企业ProviderSecret:'.__LINE__, $property_id,$qyRegisterId,$business_type,$corpid],'qyweixin/qyRegisterErrLog',1);
                return array('errcode' => 1001, 'errmsg' => '请前往“服务商管理端-应用管理-通用开发参数中复制ProviderSecret配置到企业微信配置中');
            }
            if (empty($template_id)) {
                fdump_api(['qyRegister-line请配置企业推广码:'.__LINE__, $property_id,$qyRegisterId,$business_type,$provider_secret],'qyweixin/qyRegisterErrLog',1);
                return array('errcode' => 0, 'errmsg' => '请前往“服务商管理端-应用管理-推广二维码”，创建的推广码详情复制到企业微信配置中');
            }
            $params = [
                'corpid' => $corpid,
                'provider_secret' => $provider_secret,
            ];
            $provider_access_msg = invoke_cms_model('Access_token_common_expires/get_provider_token', $params);
            $provider_access_msg=$provider_access_msg['retval'];
            if (!$provider_access_msg['errcode']) {
                $provider_access_token = $provider_access_msg['access_token'];
                if ($property_id) {
                    $where = [
                        'is_del' => 0,
                        'from' => 0,
                        'business_type' => $business_type,
                        'business_id' => $property_id,
                        'type' => 'qyRegisterSelf',
                        'wx_bind_id' => 0
                    ];
                } elseif ($qyRegisterId) {
                    $property_id = 0;
                    $where = [
                        'is_del' => 0,
                        'from' => 0,
                        'business_type' => $business_type,
                        'randomNumber' => $qyRegisterId,
                        'type' => 'qyRegisterSelf',
                        'wx_bind_id' => 0
                    ];
                }
                $qywx_guide_about = $db_village_qywx_guide_about->getOne($where);
                if ($qywx_guide_about) {
                    $guide_about_data = [];
                    $type = $qywx_guide_about['type'];
                    if (!$qyRegisterId && !$qywx_guide_about['randomNumber']) {
                        $qyRegisterId = $type.date('YmdHi') . createRandomStr(5, true).$qywx_guide_about['from'];
                        $guide_about_data['randomNumber'] = $qyRegisterId;
                    } elseif ($qyRegisterId && !$qywx_guide_about['randomNumber']) {
                        $guide_about_data['randomNumber'] = $qyRegisterId;
                    }
                    if (!$qyRegisterId && $qywx_guide_about['randomNumber']) {
                        $qyRegisterId = $qywx_guide_about['randomNumber'];
                    }
                    if ($property_id && !$qywx_guide_about['business_id']) {
                        $guide_about_data['business_id'] = $property_id;
                    }
                    if (!empty($guide_about_data)) {
                        $guide_about_data['update_time'] = time();
                        $save_id= $db_village_qywx_guide_about->saveOne($where,$guide_about_data);
                        if ($save_id!==false) {
                        } else {
                            fdump_api(['qyRegister-line添加记录失败:'.__LINE__, $property_id,$qyRegisterId,$business_type,$guide_about_data, $db_village_qywx_guide_about->_sql(),$db_village_qywx_guide_about->getDbError()],'qyweixin/qyRegisterErrLog',1);
                            return array('errcode' => 0, 'errmsg' => '添加记录失败');
                        }
                    }
                    $add_id = $qywx_guide_about['id'];
                } else {
                    $type = 'qyRegisterSelf';
                    $guide_about_data = [
                        'is_del' => 0,
                        'business_type' =>$business_type,
                        'type' => $type,
                        'from' => 0,
                        'add_time' => time()
                    ];
                    if (!$qyRegisterId) {
                        // 长串保持为20位
                        $qyRegisterId = $type.date('YmdHi') . createRandomStr(5, true).$guide_about_data['from'];
                    }
                    if ($qyRegisterId) {
                        $guide_about_data['randomNumber'] = $qyRegisterId;
                    }
                    if ($property_id) {
                        $guide_about_data['business_id'] = $property_id;
                    }
                    $add_id= $db_village_qywx_guide_about->addOne($guide_about_data);
                    if (!$add_id) {
                        fdump_api(['qyRegister-line添加记录失败:'.__LINE__, $property_id,$qyRegisterId,$business_type,$guide_about_data, $db_village_qywx_guide_about->_sql(),$db_village_qywx_guide_about->getDbError()],'qyweixin/qyRegisterErrLog',1);
                        return array('errcode' => 0, 'errmsg' => '添加记录失败');
                    }
                }
                $state = "{$qyRegisterId}";
               //  $state = "property#{$property_id}|{$type}#{$qyRegisterId}";
                $params = [
                    'provider_access_token' => $provider_access_token,
                    'template_id' => $template_id,
                    'state'=>$state
                ];
                $register_code_msg = invoke_cms_model('Access_token_common_expires/get_register_code', $params);
                $register_code_msg=$register_code_msg['retval'];
               if ($register_code_msg['errcode']) {
                   fdump_api(['qyRegister-line错误:'.__LINE__, $property_id,$qyRegisterId,$business_type,$provider_access_token, $template_id,$state,$register_code_msg],'qyweixin/qyRegisterErrLog',1);
                   return $register_code_msg;
                }
                $register_code = $register_code_msg['register_code'];
                fdump_api(['register_code-line:'.__LINE__, $property_id,$qyRegisterId,$business_type,$register_code,$register_code_msg],'qyweixin/qyRegisterLog',1);
            } else {
                fdump_api(['qyRegister-line错误:'.__LINE__, $property_id,$qyRegisterId,$business_type,$corpid, $provider_secret,$provider_access_msg],'qyweixin/qyRegisterErrLog',1);
                return $provider_access_msg;
            }
            $trusted_ip = $_SERVER['SERVER_ADDR'];
            $siteIp = GetHostByName($_SERVER['SERVER_NAME']);
            if ($siteIp=='127.0.0.1' && $trusted_ip) {
                $siteIp = $trusted_ip;
            }
            $site_url = cfg('site_url');
            $domainName = str_replace('http://','',$site_url);
            $domainName = str_replace('https://','',$domainName);
            $ip = get_client_ip(0);
            $data = array(
                'site_url' => cfg('site_url'),
                'siteIp' => $siteIp,
                'domainName' => $domainName,
                'ip' => $ip,
                'qyRegisterId' => $qyRegisterId,
                'property_id' => $property_id,
            );
            $qyRegisterUrl = '';
            $SuiteID = cfg('enterprise_wx_provider_suiteid');
            $provider_config = [
                'corpid' => $corpid,
                'SuiteID' => $SuiteID,
                'provider_secret' => $provider_secret,
                'template_id' => $template_id,
                'provider_access_token' => $provider_access_token,
            ];
            $arr['provider_config'] = $provider_config;
        } else {
            $trusted_ip = $_SERVER['SERVER_ADDR'];
            $siteIp = GetHostByName($_SERVER['SERVER_NAME']);
            if ($siteIp=='127.0.0.1' && $trusted_ip) {
                $siteIp = $trusted_ip;
            }
            $site_url = cfg('site_url');
            $domainName = str_replace('http://','',$site_url);
            $domainName = str_replace('https://','',$domainName);
            $ip = get_client_ip(0);
            $data = array(
                'site_url' => cfg('site_url'),
                'siteIp' => $siteIp,
                'domainName' => $domainName,
                'ip' => $ip,
                'qyRegisterId' => $qyRegisterId,
                'property_id' => $property_id,
            );

            $qyRegisterUrl = $this->post_url ."index.php?g=Index&c=Qywx&a=qyRegister";
            $register_code_msg =http_request($qyRegisterUrl,'POST',http_build_query($data));
            if ($register_code_msg[0]==200){
                $register_code_msg1=json_decode($register_code_msg[1],true);
                if ($register_code_msg1['url']) {
                    $qyRegisterId = $register_code_msg1['qyRegisterId'];
                    // 成功返回了 连接 做记录
                    if ($property_id) {
                        $where = [
                            'is_del' => 0,
                            'from' => 0,
                            'business_type' => $business_type,
                            'business_id' => $property_id,
                            'type' => 'qyRegisterPost',
                            'site_url' => $site_url,
                            'qyResult' => '',
                        ];
                    } elseif ($qyRegisterId) {
                        $property_id = 0;
                        $where = [
                            'is_del' => 0,
                            'from' => 0,
                            'business_type' => $business_type,
                            'randomNumber' => $qyRegisterId,
                            'type' => 'qyRegisterPost',
                            'site_url' => $site_url,
                            'qyResult' => '',
                        ];
                    }
                    $qywx_guide_about = $db_village_qywx_guide_about->getOne($where);
                    if ($qywx_guide_about) {
                        $guide_about_data = [];
                        if ($qyRegisterId && !$qywx_guide_about['randomNumber']) {
                            $guide_about_data['randomNumber'] = $qyRegisterId;
                        }
                        if ($property_id && !$qywx_guide_about['business_id']) {
                            $guide_about_data['business_id'] = $property_id;
                        }
                        if ($siteIp && $siteIp!=$qywx_guide_about['siteIp']) {
                            $guide_about_data['siteIp'] = $siteIp;
                        }
                        if ($ip && $ip!=$qywx_guide_about['ip']) {
                            $guide_about_data['ip'] = $ip;
                        }
                        if ($domainName && $domainName!=$qywx_guide_about['domainName']) {
                            $guide_about_data['domainName'] = $domainName;
                        }
                    $param = serialize($data);
                    if ($param && $param!=$qywx_guide_about['param']) {
                        $guide_about_data['param'] = $param;
                    }
                    if ($qyRegisterUrl && $qyRegisterUrl!=$qywx_guide_about['param_url']) {
                        $guide_about_data['param_url'] = $qyRegisterUrl;
                    }
                    $param_result = serialize($register_code_msg1);
                    if ($param_result && $param_result!=$qywx_guide_about['param_result']) {
                        $guide_about_data['param_result'] = $param_result;
                    }
                    if (!empty($guide_about_data)) {
                            $guide_about_data['update_time'] = time();
                            $save_id = $db_village_qywx_guide_about->saveOne($where,$guide_about_data);
                            if ($save_id!==false) {
                            } else {
                              //   fdump_api(['qyRegister-linePost添加记录失败:'.__LINE__, $property_id,$qyRegisterId,$business_type,$guide_about_data, $db_village_qywx_guide_about->_sql(),$db_village_qywx_guide_about->getDbError()],'qyweixin/qyRegisterErrLog',1);
                                return array('errcode' => 0, 'errmsg' => '添加记录失败');
                            }
                        }
                    } else {
                        $type = 'qyRegisterPost';
                        $guide_about_data = [
                            'is_del' => 0,
                            'business_type' => $business_type,
                            'type' => $type,
                            'from' => 0,
                            'business_id' => $property_id,
                        'site_url' => $site_url?$site_url:'',
                            'siteIp' => $siteIp?$siteIp:'',
                            'ip' => $ip?$ip:'',
                            'domainName' => $domainName?$domainName:'',
                            'add_time' => time()
                        ];
                        if ($qyRegisterId) {
                            $guide_about_data['randomNumber'] = $qyRegisterId;
                        }
                        if ($property_id) {
                            $guide_about_data['business_id'] = $property_id;
                        }
                        $guide_about_data['param'] = serialize($data);
                        $guide_about_data['param_url'] = $qyRegisterUrl;
                        $guide_about_data['param_result'] = serialize($register_code_msg1);
                        $add_id = $db_village_qywx_guide_about->addOne($guide_about_data);
                        if (!$add_id) {
                           //  fdump_api(['qyRegister-linePost添加记录失败:'.__LINE__, $property_id,$qyRegisterId,$business_type,$guide_about_data, $db_village_qywx_guide_about->_sql(),$db_village_qywx_guide_about->getDbError()],'qyweixin/qyRegisterErrLog',1);
                            return array('errcode' => 0, 'errmsg' => '添加记录失败');
                        }
                    }
                } else {
                 //    fdump_api(['qyRegister-linePost请求返回异常:'.__LINE__, $property_id,$qyRegisterId,$business_type,$qyRegisterUrl,$data,$register_code_msg1],'qyweixin/qyRegisterErrLog',1);
                    return array('errcode' => 0, 'errmsg' => '添加记录失败');
                }
            }
           //  fdump_api(['qyRegister-linePost请求返回:'.__LINE__, $property_id,$qyRegisterId,$business_type,$qyRegisterUrl,$data,$register_code_msg1],'qyweixin/qyRegisterLog',1);

            $register_code_msg1['randomNumber'] = $register_code_msg1['qyRegisterId'];
            return $register_code_msg1;
        }
        $arr = [
            'errcode' => 0,
            'errmsg' => '',
        ];
        // 注册按钮链接的生成和嵌入
        $url = "https://open.work.weixin.qq.com/3rdservice/wework/register?register_code=$register_code";
        $arr['url'] = $url;
        $arr['randomNumber'] = $qyRegisterId;
        if ($add_id) {
            $guide_about_data = [];
            $guide_about_data['param'] = serialize($data);
            $guide_about_data['param_url'] = $qyRegisterUrl;
            $guide_about_data['param_result'] = serialize($register_code_msg);
            $guide_about_data['update_time'] = time();
            $where = [
                'id' => $add_id
            ];
            $save_id = $db_village_qywx_guide_about->saveOne($where,$guide_about_data);
            if ($save_id!==false) {
            } else {
                fdump_api(['qyRegister-line添加记录失败:'.__LINE__, $property_id,$qyRegisterId,$business_type,$guide_about_data, $db_village_qywx_guide_about->_sql(),$db_village_qywx_guide_about->getDbError()],'qyweixin/qyRegisterErrLog',1);
                return array('errcode' => 0, 'errmsg' => '添加记录失败');
            }
        }
        return $arr;
    }

    /**
     * 安装企业微信
     * @author:zhubaodi
     * @date_time: 2021/7/29 10:31
     */
    public function qyInstall($property_id=0,$qyInstallId=0,$business_type='property') {
        $service_provider_common_set = cfg('service_provider_common_set');
        $db_config=new Config();
        $site_url = cfg('site_url');
        $db_village_qywx_guide_about =new VillageQywxGuideAbout();
        if (1==$service_provider_common_set) {
            $where_suite_ticket = [
                'name' => 'enterprise_wx_suite_ticket'
            ];
            $SuiteTicket = $db_config->getOne($where_suite_ticket,'value');
            $SuiteTicket = trim($SuiteTicket['value']);
            $where_enterprise_wx_corpid = [
                'name' => 'enterprise_wx_corpid'
            ];
            $corpid =$db_config->getOne($where_enterprise_wx_corpid,'value');
            $corpid = trim($corpid['value']);
            $where_enterprise_wx_provider_secret = [
                'name' => 'enterprise_wx_provider_secret'
            ];
            $Secret = $db_config->getOne($where_enterprise_wx_provider_secret,'value');
            $Secret = trim($Secret['value']);
            $where_enterprise_wx_provider_suiteid = [
                'name' => 'enterprise_wx_provider_suiteid'
            ];
            $SuiteID = $db_config->getOne($where_enterprise_wx_provider_suiteid,'value');
            $SuiteID = trim($SuiteID['value']);
            $where_enterprise_wx_provider_token = [
                'name' => 'enterprise_wx_provider_token'
            ];
            $Token = $db_config->getOne($where_enterprise_wx_provider_token,'value');
            $Token = trim($Token['value']);
            if (empty($corpid)) {
                fdump_api(['qyInstall-line请配置企业微信ID:'.__LINE__, $property_id,$qyInstallId,$business_type],'qyweixin/qyInstallErrLog',1);
                return array('errcode' => 1001, 'errmsg' => '请配置企业微信ID');
            }
            if (empty($Secret)) {
                fdump_api(['qyInstall-line请配置企业服务商应用Secret:'.__LINE__, $property_id,$qyInstallId,$business_type,$corpid],'qyweixin/qyInstallErrLog',1);
                return array('errcode' => 1001, 'errmsg' => '请前往“服务商管理端-应用管理-网页应用-对应创建的普通应用”中复制Secret到企业微信配置中');
            }
            if (empty($SuiteID)) {
                fdump_api(['qyInstall-line请配置企业服务商应用SuiteID:'.__LINE__, $property_id,$qyInstallId,$business_type,$corpid,$Secret],'qyweixin/qyInstallErrLog',1);
                return array('errcode' => 0, 'errmsg' => '请前往“服务商管理端-应用管理-网页应用-对应创建的普通应用”中复制SuiteID到企业微信配置中');
            }
            if (empty($Token)) {
                fdump_api(['qyInstall-line请配置企业服务商应用Token:'.__LINE__, $property_id,$qyInstallId,$business_type,$corpid,$SuiteID,$Secret],'qyweixin/qyInstallErrLog',1);
                return array('errcode' => 0, 'errmsg' => '请前往“服务商管理端-应用管理-网页应用-对应创建的普通应用”中复制Token到企业微信配置中');
            }
            if (empty($SuiteTicket)) {
                fdump_api(['qyInstall-line请配置企业服务商应用SuiteTicket:'.__LINE__, $property_id,$qyInstallId,$business_type,$corpid,$SuiteID,$Secret,$Token],'qyweixin/qyInstallErrLog',1);
                return array('errcode' => 0, 'errmsg' => '请前往“服务商管理端-应用管理-网页应用-对应创建的普通应用”中正确完成回调配置');
            }
            $provider_config = [
                'corpid' => $corpid,
                'Secret' => $Secret,
                'SuiteID' => $SuiteID,
                'Token' => $Token,
                'SuiteTicket' => $SuiteTicket,
            ];
            $now = time();
         //    $db_access_token_common_expires = D('Access_token_common_expires');
            $db_access_token_common_expires=new AccessTokenCommonExpires();
            // 获取 获取第三方应用凭证
            $params = [
                'property_id' => $property_id,
                'param' => $provider_config,
                'now_time'=>$now
            ];
            $suite_access_token_msg = invoke_cms_model('Access_token_common_expires/get_suite_access_token', $params);
            $suite_access_token_msg=$suite_access_token_msg['retval'];
            if (!empty($suite_access_token_msg['errcode'])) {
                fdump_api(['qyInstall-line获取第三方应用凭证失败:'.__LINE__, $property_id,$qyInstallId,$business_type,$property_id,$provider_config,$now,$suite_access_token_msg],'qyweixin/qyInstallErrLog',1);
                return $suite_access_token_msg;
            }
            $suite_access_token = $suite_access_token_msg['access_token'];
            // 获取预授权码
            $params = [
                'property_id' => $property_id,
                'suite_access_token' => $suite_access_token,
                'provider_config'=>$provider_config,
                'now'=>$now
            ];
            $pre_auth_code_msg = invoke_cms_model('Access_token_common_expires/get_pre_auth_code', $params);
            $pre_auth_code_msg=$pre_auth_code_msg['retval'];
            if (!empty($pre_auth_code_msg['errcode'])) {
                fdump_api(['qyInstall-line获取预授权码失败:'.__LINE__, $property_id,$qyInstallId,$business_type,$property_id,$suite_access_token,$now,$pre_auth_code_msg],'qyweixin/qyInstallErrLog',1);
                return $pre_auth_code_msg;
            }
            $pre_auth_code = $pre_auth_code_msg['access_token'];
            $where_pre_auth_code = [
                'type' =>'pre_auth_code',
                'access_id' =>$corpid.'_preauthcode_'.$SuiteID,
            ];

            $pre_auth_code_data = $db_access_token_common_expires->getOne($where_pre_auth_code);
            $set = [
                'access_token_expire'=> $now
            ];
            $db_access_token_common_expires->saveOne(['id'=> $pre_auth_code_data['id']],$set);
            $params = [
                'suite_access_token' => $suite_access_token,
                'pre_auth_code' => $pre_auth_code
            ];
            $set_session_info = invoke_cms_model('Access_token_common_expires/set_session_info', $params);
            $set_session_info=$set_session_info['retval'];
            if (!empty($set_session_info['errcode'])) {
                fdump_api(['qyInstall-line设置授权配置失败:'.__LINE__, $property_id,$qyInstallId,$business_type,$suite_access_token, $pre_auth_code,$set_session_info],'qyweixin/qyInstallErrLog',1);
                return $set_session_info;
            }
            if ($property_id) {
                $where = [
                    'is_del' => 0,
                    'from' => 0,
                    'business_type' => $business_type,
                    'business_id' => $property_id,
                    'type' => 'qyInstallSelf',
                    'wx_bind_id' => 0
                ];
            } elseif ($qyInstallId) {
                $property_id = 0;
                $where = [
                    'is_del' => 0,
                    'from' => 0,
                    'business_type' => $business_type,
                    'randomNumber' => $qyInstallId,
                    'type' => 'qyInstallSelf',
                    'wx_bind_id' => 0
                ];
            }
            if (empty($where)) {
                $qywx_guide_about = [];
            } else {
                $qywx_guide_about = $db_village_qywx_guide_about->getOne($where);
            }
            if ($qywx_guide_about) {
                $guide_about_data = [];
                $type = $qywx_guide_about['type'];
                if (!$qyInstallId && !$qywx_guide_about['randomNumber']) {
                    $qyInstallId = $type.date('YmdHi') . createRandomStr(5, true).$qywx_guide_about['from'];
                    $guide_about_data['randomNumber'] = $qyInstallId;
                } elseif ($qyInstallId && !$qywx_guide_about['randomNumber']) {
                    $guide_about_data['randomNumber'] = $qyInstallId;
                }
                if (!$qyInstallId && $qywx_guide_about['randomNumber']) {
                    $qyInstallId = $guide_about_data['randomNumber'];
                }
                if ($property_id && !$qywx_guide_about['business_id']) {
                    $guide_about_data['business_id'] = $property_id;
                }
                $type = $qywx_guide_about['type'];
                if (!empty($guide_about_data)) {
                    $guide_about_data['update_time'] = time();
                    $save_id = $db_village_qywx_guide_about->saveOne($where,$guide_about_data);
                    if ($save_id!==false) {
                    } else {
                        fdump_api(['qyInstall-lineSelf添加记录失败:'.__LINE__, $property_id,$qyInstallId,$business_type,$guide_about_data, $db_village_qywx_guide_about->_sql(),$db_village_qywx_guide_about->getDbError()],'qyweixin/qyInstallErrLog',1);
                        return array('errcode' => 0, 'errmsg' => '添加记录失败');
                    }
                }
                $add_id = $qywx_guide_about['id'];
            } else {
                $type = 'qyInstallSelf';
                $guide_about_data = [
                    'is_del' => 0,
                    'business_type' => $business_type,
                    'type' => $type,
                    'from' => 0,
                    'add_time' => time()
                ];
                if (!$qyInstallId) {
                    // 长串保持为20位
                    $qyInstallId = $type.date('YmdHi') . createRandomStr(5, true).$guide_about_data['from'];
                }
                if ($qyInstallId) {
                    $guide_about_data['randomNumber'] = $qyInstallId;
                }
                if ($property_id) {
                    $guide_about_data['business_id'] = $property_id;
                }
                $add_id = $db_village_qywx_guide_about->addOne($guide_about_data);
                if (empty($add_id)) {
                    fdump_api(['qyInstall-lineSelf添加记录失败:'.__LINE__, $property_id,$qyInstallId,$business_type,$guide_about_data, $db_village_qywx_guide_about->_sql(),$db_village_qywx_guide_about->getDbError()],'qyweixin/qyInstallErrLog',1);
                    return array('errcode' => 0, 'errmsg' => '添加记录失败');
                }
            }
          //  $state = "property#{$property_id}|{$type}#{$qyInstallId}";
            $state = "{$qyInstallId}";
            $redirect_url = $site_url . "/index.php?g=Index&c=Qywx&a=auth_back&suite_id={$SuiteID}&state={$state}";
            $redirect_url = urlencode($redirect_url);
            // 第三方服务商在自己的网站中放置“企业微信应用授权”的入口，引导企业微信管理员进入应用授权页。授权页网址为:
            // https://open.work.weixin.qq.com/3rdapp/install?suite_id=SUITE_ID&pre_auth_code=PRE_AUTH_CODE&redirect_uri=REDIRECT_URI&state=STATE
            $bind_url ="https://open.work.weixin.qq.com/3rdapp/install?suite_id={$SuiteID}&pre_auth_code={$pre_auth_code}&redirect_uri={$redirect_url}&state={$state}";
            $arr = [
                'errcode' => 0,
                'errmsg' => '',
            ];
            $arr['url'] = $bind_url;
            $arr['randomNumber'] = $qyInstallId;
            $arr['provider_config'] = $provider_config;
            if ($add_id) {
                $trusted_ip = $_SERVER['SERVER_ADDR'];
                $siteIp = GetHostByName($_SERVER['SERVER_NAME']);
                if ($siteIp=='127.0.0.1' && $trusted_ip) {
                    $siteIp = $trusted_ip;
                }
                $site_url = cfg('site_url');
                $domainName = str_replace('http://','',$site_url);
                $domainName = str_replace('https://','',$domainName);
                $ip = get_client_ip(0);
                $data = array(
                    'site_url' => cfg('site_url'),
                    'siteIp' => $siteIp,
                    'domainName' => $domainName,
                    'ip' => $ip,
                    'qyInstallId' => $qyInstallId,
                    'property_id' => $property_id,
                );
                $guide_about_data = [];
                $guide_about_data['param'] = serialize($data);
                $guide_about_data['param_url'] = '';
                $guide_about_data['param_result'] = serialize($arr);
                $guide_about_data['update_time'] = time();
                $where = [
                    'id' => $add_id
                ];
                $save_id = $db_village_qywx_guide_about->saveOne($where,$guide_about_data);
                if ($save_id!==false) {
                } else {
                    fdump_api(['qyRegister-lineSelf添加记录失败:'.__LINE__, $property_id,$qyInstallId,$business_type,$guide_about_data, $db_village_qywx_guide_about->_sql(),$db_village_qywx_guide_about->getDbError()],'qyweixin/qyRegisterErrLog',1);
                    return array('errcode' => 0, 'errmsg' => '添加记录失败');
                }
            }
            unset($arr['provider_config']);
            return $arr;
        } else {
            $trusted_ip = $_SERVER['SERVER_ADDR'];
            $siteIp = GetHostByName($_SERVER['SERVER_NAME']);
            if ($siteIp=='127.0.0.1' && $trusted_ip) {
                $siteIp = $trusted_ip;
            }
            $site_url = cfg('site_url');
            $domainName = str_replace('http://','',$site_url);
            $domainName = str_replace('https://','',$domainName);
            $ip = get_client_ip(0);
            $data = array(
                'site_url' => cfg('site_url'),
                'siteIp' => $siteIp,
                'domainName' => $domainName,
                'ip' => $ip,
                'qyInstallId' => $qyInstallId,
                'property_id' => $property_id,
            );
            $qyInstallUrl = $this->post_url ."index.php?g=Index&c=Qywx&a=qyInstall";
            $install_msg = http_request($qyInstallUrl,'POST', http_build_query($data));
            if ($install_msg[0]==200){
                $install_msg1=json_decode($install_msg[1],true);
                if ($install_msg1['url']) {
                    $qyInstallId = $install_msg1['qyInstallId'];
                    // 成功返回了 连接 做记录
                    if ($property_id) {
                        $where = [
                            'is_del' => 0,
                            'from' => 0,
                            'business_type' => $business_type,
                            'business_id' => $property_id,
                        'type' => 'qyInstallPost',
                            'site_url' => $site_url,
                            'qyResult' => '',
                        ];
                    } elseif ($qyInstallId) {
                        $property_id = 0;
                        $where = [
                            'is_del' => 0,
                            'from' => 0,
                            'business_type' => $business_type,
                            'randomNumber' => $qyInstallId,
                        'type' => 'qyInstallPost',
                            'site_url' => $site_url,
                            'qyResult' => '',
                        ];
                    }
                    $qywx_guide_about = $db_village_qywx_guide_about->getOne($where);
                    if ($qywx_guide_about) {
                        $guide_about_data = [];
                        if ($qyInstallId && !$qywx_guide_about['randomNumber']) {
                            $guide_about_data['randomNumber'] = $qyInstallId;
                        }
                        if ($property_id && !$qywx_guide_about['business_id']) {
                            $guide_about_data['business_id'] = $property_id;
                        }
                        if ($siteIp && $siteIp!=$qywx_guide_about['siteIp']) {
                            $guide_about_data['siteIp'] = $siteIp;
                        }
                        if ($ip && $ip!=$qywx_guide_about['ip']) {
                            $guide_about_data['ip'] = $ip;
                        }
                        if ($domainName && $domainName!=$qywx_guide_about['domainName']) {
                            $guide_about_data['domainName'] = $domainName;
                        }
                    $param = serialize($data);
                    if ($param && $param!=$qywx_guide_about['param']) {
                        $guide_about_data['param'] = $param;
                    }
                    if ($qyInstallUrl && $qyInstallUrl!=$qywx_guide_about['param_url']) {
                            $guide_about_data['param_url'] = $qyInstallUrl;
                    }
                    $param_result = serialize($install_msg);
                    if ($param_result && $param_result!=$qywx_guide_about['param_result']) {
                        $guide_about_data['param_result'] = $param_result;
                    }
                    if (!empty($guide_about_data)) {
                            $guide_about_data['update_time'] = time();
                            $save_id = $db_village_qywx_guide_about->saveOne($where,$guide_about_data);
                            if ($save_id!==false) {
                            } else {
                                fdump_api(['qyInstallSelf添加记录失败:'.__LINE__, $property_id,$qyInstallId,$business_type,$guide_about_data, $db_village_qywx_guide_about->_sql(),$db_village_qywx_guide_about->getDbError()],'qyweixin/qyRegisterErrLog',1);
                                return array('errcode' => 0, 'errmsg' => '添加记录失败');
                            }
                        }
                    } else {
                    $type = 'qyInstallPost';
                        $guide_about_data = [
                            'is_del' => 0,
                            'business_type' => $business_type,
                            'type' => $type,
                            'from' => 0,
                            'business_id' => $property_id,
                        'site_url' => $site_url?$site_url:'',
                            'siteIp' => $siteIp?$siteIp:'',
                            'ip' => $ip?$ip:'',
                            'domainName' => $domainName?$domainName:'',
                            'add_time' => time()
                        ];
                        if ($qyInstallId) {
                            $guide_about_data['randomNumber'] = $qyInstallId;
                        }
                        if ($property_id) {
                            $guide_about_data['business_id'] = $property_id;
                        }
                        $guide_about_data['param'] = serialize($data);
                        $guide_about_data['param_url'] = $qyInstallUrl;
                        $guide_about_data['param_result'] = serialize($install_msg1);
                        $add_id = $db_village_qywx_guide_about->addOne($guide_about_data);
                        if (!$add_id) {
                            fdump_api(['qyInstallSelf添加记录失败:'.__LINE__, $property_id,$qyInstallId,$business_type,$guide_about_data, $db_village_qywx_guide_about->_sql(),$db_village_qywx_guide_about->getDbError()],'qyweixin/qyRegisterErrLog',1);
                            return array('errcode' => 0, 'errmsg' => '添加记录失败');
                        }
                    }
                } else {
                    fdump_api(['qyInstallSelf请求返回异常:'.__LINE__, $property_id,$qyInstallId,$business_type,$qyInstallUrl,$data,$install_msg1],'qyweixin/qyRegisterErrLog',1);
                }
            }
            fdump_api(['qyInstallSelf请求返回:'.__LINE__, $property_id,$qyInstallId,$business_type,$qyInstallUrl,$data,$install_msg1],'qyweixin/qyRegisterLog',1);
            $install_msg1['randomNumber'] = $install_msg1['qyInstallId'];
            return $install_msg1;
        }

    }

    /**
     * 查询安装/注册结果
     * @author:zhubaodi
     * @date_time: 2021/8/3 13:23
     */
    public function getResult($randomNumber,$type='login',$property_id=0,$business_type='property'){
            fdump_api(['getResult-line查询数据:'.__LINE__, $randomNumber,$type,$business_type],'qyweixin/v20Admin/getResultLog',1);
            $db_village_qywx_guide_about=new VillageQywxGuideAbout();
            $qywx_guide_about=$db_village_qywx_guide_about->getOne(['randomNumber'=>$randomNumber, 'business_type' => $business_type]);
            if (empty($qywx_guide_about)){
                fdump_api(['getResult-line查询数据:'.__LINE__, $randomNumber,$type,$business_type],'qyweixin/v20Admin/getResultErrLog',1);
                return array('errcode' => 1001, 'errmsg' => '查询对象不存在');
            }else{
                $login_type_arr = ['qyLoginSelf', 'qyLoginPost'];
                $install_type_arr = ['qyInstallSelf', 'qyInstallPost'];
                $register_type_arr = ['qyRegisterSelf', 'qyRegisterPost'];
                $type_arr = ['login', 'install','register'];
                if ('login'==$type && !in_array($qywx_guide_about['type'], $login_type_arr)) {
                    fdump_api(['qyGuideAbout-line查询数据和对应类型不符:'.__LINE__, $qywx_guide_about,$randomNumber,$type,$business_type,$_POST,$login_type_arr],'qyweixin/v20Admin/getResultErrLog',1);
                    return array('errcode' => 1001, 'errmsg' => '查询对象不存在');
                } elseif ('install'==$type && !in_array($qywx_guide_about['type'], $install_type_arr)) {
                    fdump_api(['qyGuideAbout-line查询数据和对应类型不符:'.__LINE__, $qywx_guide_about,$randomNumber,$type,$business_type,$_POST,$install_type_arr],'qyweixin/v20Admin/getResultErrLog',1);
                    return array('errcode' => 1001, 'errmsg' => '查询对象不存在');
                } elseif ('register'==$type && !in_array($qywx_guide_about['type'], $register_type_arr)) {
                    fdump_api(['qyGuideAbout-line查询数据和对应类型不符:'.__LINE__, $qywx_guide_about,$randomNumber,$type,$business_type,$_POST,$register_type_arr],'qyweixin/v20Admin/getResultErrLog',1);
                    return array('errcode' => 1001, 'errmsg' => '查询对象不存在');
                }elseif(!in_array($type,$type_arr)) {
                    fdump_api(['qyGuideAbout-line查询数据和对应类型不符:'.__LINE__, $qywx_guide_about,$randomNumber,$type,$business_type,$_POST,$register_type_arr],'qyweixin/v20Admin/getResultErrLog',1);
                    return array('errcode' => 1001, 'errmsg' => '查询对象不存在');
                }
                if (!$property_id && $qywx_guide_about['business_id']) {
                    $property_id = $qywx_guide_about['business_id'];
                }
                // 远程类型
                $post_type_arr = ['qyLoginPost', 'qyInstallPost', 'qyRegisterPost'];
                // 如果是登陆 查询下获取到的值 然后进行处理
                if ($qywx_guide_about['qyResult']) {
                    $qyResult = unserialize($qywx_guide_about['qyResult']);
                }
                if ($qywx_guide_about['authCorpInfo']) {
                    $authCorpInfo = unserialize($qywx_guide_about['authCorpInfo']);
                }
                if ($qywx_guide_about['param_result']) {
                    $param_result = unserialize($qywx_guide_about['param_result']);
                }
                fdump_api(['getResult-line查询数据:'.__LINE__,$property_id, $qyResult,$authCorpInfo,$param_result],'qyweixin/v20Admin/getResultLog',1);
                if (empty($qyResult) && in_array($qywx_guide_about['type'], $post_type_arr)) {
                    $trusted_ip = $_SERVER['SERVER_ADDR'];
                    $siteIp = GetHostByName($_SERVER['SERVER_NAME']);
                    if ($siteIp=='127.0.0.1' && $trusted_ip) {
                        $siteIp = $trusted_ip;
                    }
                    $site_url = cfg('site_url');
                    $domainName = str_replace('http://','',$site_url);
                    $domainName = str_replace('https://','',$domainName);
                    $ip = get_client_ip(0);
                    $data = array(
                        'site_url' =>cfg('site_url'),
                        'siteIp' => $siteIp,
                        'domainName' => $domainName,
                        'ip' => $ip,
                        'randomNumber' => $randomNumber,
                        'property_id' => $property_id,
                    );
                    $qyGuideAboutUrl = $this->post_url ."index.php?g=Index&c=Qywx&a=qyGuideAbout";
                    $guide_about_msg = http_request($qyGuideAboutUrl,'POST', $data);
                    fdump_api(['getResult-line查询数据:'.__LINE__, $qyGuideAboutUrl,$data,$guide_about_msg],'qyweixin/v20Admin/getResultLog',1);
                    if ($guide_about_msg[0]==200){
                        $guide_about_msg=json_decode($guide_about_msg[1],true);
                        if ($guide_about_msg['errcode']) {
                            return $guide_about_msg;
                        }
                        $other_qywx_guide_about = $guide_about_msg['info'];
                        if ($other_qywx_guide_about['qyResult']) {
                            $qyResult = unserialize($other_qywx_guide_about['qyResult']);
                        }
                        if ($other_qywx_guide_about['authCorpInfo']) {
                            $authCorpInfo = unserialize($other_qywx_guide_about['authCorpInfo']);
                        }
                        if ($other_qywx_guide_about['param_result']) {
                            $param_result = unserialize($other_qywx_guide_about['param_result']);
                        }
                        if (!$property_id && $other_qywx_guide_about['business_id']) {
                            $property_id = $other_qywx_guide_about['business_id'];
                        }
                        fdump_api(['getResult-line查询数据:'.__LINE__,$property_id, $qyResult,$authCorpInfo,$param_result],'qyweixin/v20Admin/getResultLog',1);
                    }

                }
                $arr = array('errcode' => 0, 'errmsg' => '');
                $arr['type'] = $type;
                if (empty($qyResult) && 'login'==$type) {
                    $arr['login'] = false;
                    $arr['jump_url'] = '';// 登陆成功后跳转链接
                    $arr['randomNumber'] = $randomNumber;
                } elseif (empty($qyResult) && 'install'==$type) {
                    // 极速安装快鲸到企业微信——用快鲸，连接客户
                    $arr['install'] = false; // 返回下载信息失败
                    $arr['jump_url'] = ''; // 下载成功后跳转链接（注册页面暂时不需要跳转 用户物业后台）
                    $arr['randomNumber'] = $randomNumber;
                } elseif (empty($qyResult) && 'register'==$type) {
                    // 注册包含快鲸的企业微信——用快鲸，连接客户
                    $arr['register'] = false; // 返回注册信息失败
                    $arr['jump_url'] = ''; // 注册成功后跳转链接（注册页面暂时不需要跳转 用户物业后台）
                    $arr['randomNumber'] = $randomNumber;
                } else {
                    $where_qywx_guide_about = [
                        'id'=>$qywx_guide_about['id']
                    ];
                    $save_data = [];
                    if (!empty($qyResult)) {
                        $save_data['qyResult'] = serialize($qyResult);
                    }
                    if ($business_type=='property' && $property_id && $property_id != $qywx_guide_about['property_id']) {
                        $save_data['business_id'] = $property_id;
                    }
                    $db_house_enterprise_wx_bind = new HouseEnterpriseWxBind();
                    $db_house_property = new HouseProperty();

                    if (!empty($save_data) && 'login'==$type) {
                        $arr['login'] = false;
                        $arr['jump_url'] = '';// 登陆成功后跳转链接
                        $arr['randomNumber'] = $randomNumber;

                        $save_data['update_time'] = time();
                        $where_qywx_guide_about = [
                            'id'=>$qywx_guide_about['id']
                        ];
                        if (isset($qyResult['corp_info']) && isset($qyResult['corp_info']['corpid']) && $qyResult['corp_info']['corpid']) {
                            $where_bind = [
                                'bind_type' => 0,
                                'corpid' => $qyResult['corp_info']['corpid']
                            ];
                            $bind_info = $db_house_enterprise_wx_bind->getOne($where_bind);
                            if ($bind_info['bind_id']) {
                                $house_property = $db_house_property->get_one(['id' => $bind_info['bind_id']]);
                                $house_property['login_identify'] = 1;
                                $house_property['isQywx'] = 1;
                                session('property', $house_property);
                                // 给予物业管理员身份
                                $ticket = Token::createToken($bind_info['bind_id'], 8);
                                setcookie('property_access_token', $ticket, -1, '/');
                                $arr['login'] = true;
                                $arr['jump_url'] = cfg('site_url') . '/v20/public/platform/#/property/property.iframe/property_index';
                                $arr['ticket'] = $ticket;
                                $save_data['wx_bind_id'] = $bind_info['pigcms_id'];
                            }
                        }
                    }
                    elseif (!empty($qyResult) && 'install'==$type) {
                        $arr['install'] = true; // 返回下载信息失败
                        $arr['jump_url'] = ''; // 下载成功后跳转链接（注册页面暂时不需要跳转 用户物业后台）
                        $arr['randomNumber'] = $randomNumber;
                        // 直接记录即可 暂无处理
                        fdump_api(['getResult-line查询数据:'.__LINE__,$business_type, $property_id],'qyweixin/v20Admin/getResultLog',1);
                        if ($business_type=='property' && $property_id) {
                            $data = $qyResult;
                            $now_time = time();
                            $providerConfig = $data['providerConfig'];
                            if (empty($providerConfig)) {
                                $data_config = $this->getDataConfig();
                                $providerConfig['SuiteID'] = $data_config['enterprise_wx_provider_suiteid'];
                            }
                            unset($data['errcode']);
                            unset($data['errmsg']);
                            unset($data['authConfig']);
                            $data['expires_in'] = $data['expires_in'] + $now_time;
                            $data['bind_type'] = 0;
                            $data['bind_id'] = $property_id;
                            $data['wx_provider_suiteid'] = $providerConfig['SuiteID'];
                            $auth_corp_info = $data['auth_corp_info'];
                            $auth_info = $data['auth_info'];
                            if ($auth_info && !empty($auth_info['agent'])) {
                                $agent = reset($auth_info['agent']);
                                $data['agentid'] = $agent['agentid'];
                                $data['corp_square_logo_url'] = $agent['square_logo_url']?$agent['square_logo_url']:'';
                            }
                            if ($auth_corp_info) {
                                if ($auth_corp_info['corpid']) {
                                    $data['corpid'] = $auth_corp_info['corpid'];
                                }
                                $data['corp_name'] = $auth_corp_info['corp_name']? $auth_corp_info['corp_name']:'';
                                $data['corp_type'] = $auth_corp_info['corp_type']?$auth_corp_info['corp_type']:'';
                                $data['subject_type'] = $auth_corp_info['subject_type']?$auth_corp_info['subject_type']:'';
                                $data['verified_end_time'] = $auth_corp_info['verified_end_time']?$auth_corp_info['verified_end_time']:'';
                                $data['corp_wxqrcode'] = $auth_corp_info['corp_wxqrcode']?$auth_corp_info['corp_wxqrcode']:'';
                                $data['auth_corp_info'] = serialize($auth_corp_info);
                                $data['corp_user_max'] = $auth_corp_info['corp_user_max']?$auth_corp_info['corp_user_max']:0;
                                $data['corp_agent_max'] = $auth_corp_info['corp_agent_max']?$auth_corp_info['corp_agent_max']:0;
                                $data['corp_full_name'] = $auth_corp_info['corp_full_name']?$auth_corp_info['corp_full_name']:0;
                            }

                            $data['auth_info'] = serialize($auth_info);

                            $data['userid'] = $data['auth_user_info']['userid'];
                            $data['name'] = $data['auth_user_info']['name'];
                            $data['avatar'] = $data['auth_user_info']['avatar'];
                            $data['auth_user_info'] = serialize($data['auth_user_info']);
                            $data['add_time'] = time();
                            $err=false;
                            if ($is_bind = $db_house_enterprise_wx_bind->getOne(array('corpid' => $data['corpid'], 'bind_type' => 0))) {
                                if ($is_bind['bind_id'] != $property_id) {
                                    fdump_api(['getResult-line查询数据:'.__LINE__,$is_bind,$property_id],'qyweixin/v20Admin/getResultLog',1);
                                    $arr['msg'] = '该企业公众号已在其他物业完成绑定，无法绑定到当前物业!';
                                    $err=true;
                                }
                            }
                            fdump_api(['getResult-line查询数据:'.__LINE__,$data],'qyweixin/v20Admin/getResultLog',1);
                            if (isset($data['register_code_info'])) {
                                unset($data['register_code_info']);
                            }
                            if (!$err &&$is_bind = $db_house_enterprise_wx_bind->getOne(array('bind_id' => $property_id, 'bind_type' => 0))) {
                                $db_house_enterprise_wx_bind->save_one(array('bind_id' => $property_id, 'bind_type' => 0),$data);
                                $wx_bind_id = $is_bind['pigcms_id'];
                            }elseif (!$err) {
                                $wx_bind_id = $db_house_enterprise_wx_bind->add($data);
                            } elseif ($is_bind['bind_id'] == $property_id) {
                                $db_house_enterprise_wx_bind->save_one(array('pigcms_id' => $is_bind['pigcms_id']),$data);
                                $wx_bind_id = $is_bind['pigcms_id'];
                            }
                            fdump_api(['getResult-line查询数据:'.__LINE__,$wx_bind_id,$db_house_enterprise_wx_bind->getLastSql()],'qyweixin/v20Admin/getResultLog',1);
                            if ($wx_bind_id) {
                                $save_data['wx_bind_id'] = $wx_bind_id;
                                if ($qywx_guide_about['type']=='qyInstallPost') {
                                    $dataSet = array(
                                        'site_url' => cfg('site_url'),
                                        'siteIp' => $siteIp,
                                        'domainName' => $domainName,
                                        'ip' => $ip,
                                        'randomNumber' => $randomNumber,
                                        'property_id' => $property_id,
                                        'wx_bind_id' => $wx_bind_id,
                                    );
                                    $qyGuideSetUrl = $this->post_url ."index.php?g=Index&c=Qywx&a=qyGuideSet";
                                    http_request($qyGuideSetUrl,'POST', $dataSet);
                                }
                            }
                            $arr['install'] = true;
                            // 跳转配置首页
                            $arr['jump_url'] = cfg('site_url') . '/v20/public/platform/#/property/property.iframe/property_enterprise_weixin';
                        }
                    } elseif (!empty($qyResult) &&!empty($authCorpInfo)&& 'register'==$type) {
                        // 直接记录即可 暂无处理
                        // 注册包含快鲸的企业微信——用快鲸，连接客户
                        $arr['register'] = true; // 返回注册信息失败
                        $arr['jump_url'] = ''; // 注册成功后跳转链接（注册页面暂时不需要跳转 用户物业后台）
                        $arr['randomNumber'] = $randomNumber;
                        if ($business_type=='property' && $property_id) {
                            $now_time = time();
                            $data = $authCorpInfo;
                            $providerConfig = $param_result['provider_config'];
                            if (empty($providerConfig)) {
                                $data_config = $this->getDataConfig();
                                $providerConfig['SuiteID'] = $data_config['enterprise_wx_provider_suiteid'];
                            }
                            unset($data['errcode']);
                            unset($data['errmsg']);
                            $data['bind_type'] = 0;
                            $data['bind_id'] = $property_id;
                            if ($providerConfig && $providerConfig['SuiteID']) {
                                $data['wx_provider_suiteid'] = $providerConfig['SuiteID'];
                            }
                            if ($qyResult['TimeStamp'] && $qyResult['TimeStamp']) {
                                $data['add_time'] = $qyResult['TimeStamp'];
                            } else {
                                $data['add_time'] = time();
                            }
                            $now_time=time();
                            $data['expires_in'] = $authCorpInfo['expires_in'] + $now_time;
                            $data['bind_type'] = 0;
                            $data['bind_id'] = $property_id;
                            $auth_corp_info = $authCorpInfo['auth_corp_info'];
                            $auth_info = $authCorpInfo['auth_info'];
                            if ($auth_info && !empty($auth_info['agent'])) {
                                $agent = reset($auth_info['agent']);
                                $data['agentid'] = $agent['agentid'];
                                $data['corp_square_logo_url'] = $agent['square_logo_url']?$agent['square_logo_url']:'';
                            }
                            if ($auth_corp_info) {
                                if ($auth_corp_info['corpid'])  {
                                    $data['corpid'] = $auth_corp_info['corpid'];
                                }
                                $data['corp_name'] = $auth_corp_info['corp_name']? $auth_corp_info['corp_name']:'';
                                $data['corp_type'] = $auth_corp_info['corp_type']?$auth_corp_info['corp_type']:'';
                                $data['subject_type'] = $auth_corp_info['subject_type']?$auth_corp_info['subject_type']:'';
                                $data['verified_end_time'] = $auth_corp_info['verified_end_time']?$auth_corp_info['verified_end_time']:'';
                                $data['corp_wxqrcode'] = $auth_corp_info['corp_wxqrcode']?$auth_corp_info['corp_wxqrcode']:'';
                                $data['auth_corp_info'] = serialize($auth_corp_info);
                                $data['corp_user_max'] = $auth_corp_info['corp_user_max']?$auth_corp_info['corp_user_max']:0;
                                $data['corp_agent_max'] = $auth_corp_info['corp_agent_max']?$auth_corp_info['corp_agent_max']:0;
                                $data['corp_full_name'] = $auth_corp_info['corp_full_name']?$auth_corp_info['corp_full_name']:0;
                            }
                            $data['auth_info'] = serialize($auth_info);
                            $data['userid'] = $authCorpInfo['auth_user_info']['userid']?$authCorpInfo['auth_user_info']['userid']:'';
                            $data['name'] = $authCorpInfo['auth_user_info']['name']?$authCorpInfo['auth_user_info']['name']:'';
                            $data['avatar'] = $authCorpInfo['auth_user_info']['avatar']?$authCorpInfo['auth_user_info']['avatar']:'';
                            $data['auth_user_info'] = serialize($authCorpInfo['auth_user_info']);
                            $data['add_time'] = time();
                            $data['last_time'] = time();
                            $err = false;
                            if ($qyResult['AuthCorpId'] && $qyResult['AuthCorpId']) {
                                $data['corpid'] = $qyResult['AuthCorpId'];
                                if ($is_bind = $db_house_enterprise_wx_bind->getOne(array('corpid' => $data['corpid'], 'bind_type' => 0))) {
                                    if ($is_bind['bind_id'] != $property_id) {
                                        fdump_api(['qyGuideAbout-line查询数据和对应类型不符:'.__LINE__, $qywx_guide_about,$randomNumber,$type,$business_type,$_POST,$data,$is_bind],'qyweixinConfig/qyGuideAboutErrLog',1);
                                        $arr['msg'] = '该企业微信已在其他物业完成绑定，无法绑定到当前物业!';
                                        $err = true;
                                    }
                                }
                            }
                            if (isset($data['register_code_info'])) {
                                unset($data['register_code_info']);
                            }
                            if (!$err &&$is_bind = $db_house_enterprise_wx_bind->getOne(array('bind_id' => $property_id, 'bind_type' => 0))) {
                                $db_house_enterprise_wx_bind->save_one(array('bind_id' => $property_id, 'bind_type' => 0),$data);
                                $wx_bind_id = $is_bind['pigcms_id'];
                            }elseif (!$err) {
                                $wx_bind_id = $db_house_enterprise_wx_bind->add($data);
                            } elseif ($is_bind['bind_id'] == $property_id) {
                                $db_house_enterprise_wx_bind->save_one(array('pigcms_id' => $is_bind['pigcms_id']),$data);
                                $wx_bind_id = $is_bind['pigcms_id'];
                            }
                            if ($wx_bind_id) {
                                $save_data['wx_bind_id'] = $wx_bind_id;
                                if ($qywx_guide_about['type']=='qyRegisterPost') {
                                    $dataSet = array(
                                        'site_url' => cfg('site_url'),
                                        'siteIp' => $siteIp,
                                        'domainName' => $domainName,
                                        'ip' => $ip,
                                        'randomNumber' => $randomNumber,
                                        'property_id' => $property_id,
                                        'wx_bind_id' => $wx_bind_id,
                                    );
                                    $qyGuideSetUrl = $this->post_url ."index.php?g=Index&c=Qywx&a=qyGuideSet";
                                    http_request($qyGuideSetUrl,'POST', $dataSet);
                                }
                            }
                            // 跳转配置首页
                            $arr['jump_url'] = cfg('site_url') . '/v20/public/platform/#/property/property.iframe/property_enterprise_weixin';
                        }
                    }
                    $db_village_qywx_guide_about->saveOne($where_qywx_guide_about,$save_data);
                }
                return $arr;
            }
    }

    public function saveProperty($data){
        $db_village_qywx_guide_about=new VillageQywxGuideAbout();
        $qywx_guide_about=$db_village_qywx_guide_about->getOne(['randomNumber'=>$data['randomNumber'], 'business_type' => 'property']);
        if (empty($qywx_guide_about)){
            return array('errcode' => 1001, 'errmsg' => '查询对象不存在');
        }else{
           $res= $db_village_qywx_guide_about->saveOne(['randomNumber'=>$data['randomNumber'], 'business_type' => 'property'],['business_id'=>$data['propertyId']]);
          if ($res){
              return array('errcode' => 0, 'errmsg' => '');
          }else{
              return array('errcode' => 1001, 'errmsg' => '物业id更新失败');
          }
        }
    }

    /**
     * 企业微信登录
     * @author:zhubaodi
     * @date_time: 2021/8/4 14:16
     */
    public function qyLogin($property_id=0,$qyLoginId=0,$business_type='property') {
        $service_provider_common_set = cfg('service_provider_common_set');
        $site_url = cfg('site_url');
        $db_config=new Config();
        $db_village_qywx_guide_about = new VillageQywxGuideAbout();
        fdump_api(['获取企业微信配置'.__LINE__,$service_provider_common_set],'qyLogin111',1);
        if (1==$service_provider_common_set) {
            $where_enterprise_wx_corpid = [
                'name' => 'enterprise_wx_corpid'
            ];
            $corpid = $db_config->getOne($where_enterprise_wx_corpid,'value');
            $corpid = trim($corpid['value']);
            fdump_api(['获取企业微信配置'.__LINE__,$corpid],'qyLogin111',1);
            if (empty($corpid)) {
                fdump_api(['qyLogin-line请配置企业微信ID:'.__LINE__, $property_id,$qyLoginId,$business_type],'qyweixin/qyLoginErrLog',1);
                return array('errcode' => 1001, 'errmsg' => '请配置企业微信ID');
            }

            //$db_village_qywx_guide_about = M('Village_qywx_guide_about');
           //  $db_village_qywx_guide_about = new VillageQywxGuideAbout();
            if ($property_id) {
                $where = [
                    'is_del' => 0,
                    'from' => 0,
                    'business_type' => $business_type,
                    'business_id' => $property_id,
                    'type' => 'qyLoginSelf',
                    'wx_bind_id' => 0
                ];
            } elseif ($qyLoginId) {
                $property_id = 0;
                $where = [
                    'is_del' => 0,
                    'from' => 0,
                    'business_type' => $business_type,
                    'randomNumber' => $qyLoginId,
                    'type' => 'qyLoginSelf',
                    'wx_bind_id' => 0
                ];
            }
            if (empty($where)) {
                $qywx_guide_about = [];
            } else {
                $qywx_guide_about = $db_village_qywx_guide_about->getOne($where);
            }
            fdump_api(['获取企业微信配置'.__LINE__,$qywx_guide_about],'qyLogin111',1);
            if ($qywx_guide_about) {
                $guide_about_data = [];
                $type = $qywx_guide_about['type'];
                if (!$qyLoginId && !$qywx_guide_about['randomNumber']) {
                    $qyLoginId = $type . date('YmdHi') . createRandomStr(5).$qywx_guide_about['from'];
                    $guide_about_data['randomNumber'] = $qyLoginId;
                } elseif ($qyLoginId && !$qywx_guide_about['randomNumber']) {
                    $guide_about_data['randomNumber'] = $qyLoginId;
                }
                if (!$qyLoginId && $qywx_guide_about['randomNumber']) {
                    $qyLoginId = $guide_about_data['randomNumber'];
                }

                if ($property_id && !$qywx_guide_about['business_id']) {
                    $guide_about_data['business_id'] = $property_id;
                }
                if (!empty($guide_about_data)) {
                    $guide_about_data['update_time'] = time();
                    $save_id = $db_village_qywx_guide_about->saveOne($where,$guide_about_data);
                    if ($save_id!==false) {
                    } else {
                        fdump_api(['qyLoginId-lineSelf添加记录失败:'.__LINE__, $property_id,$qyLoginId,$business_type,$guide_about_data, $db_village_qywx_guide_about->_sql(),$db_village_qywx_guide_about->getDbError()],'qyweixin/qyInstallErrLog',1);
                        return array('errcode' => 0, 'errmsg' => '添加记录失败');
                    }
                }
                $add_id = $qywx_guide_about['id'];
            } else {
                $type = 'qyLoginSelf';
                $guide_about_data = [
                    'is_del' => 0,
                    'business_type' => $business_type,
                    'type' => $type,
                    'from' => 0,
                    'add_time' => time()
                ];
                if (!$qyLoginId) {
                    // 长串保持为20位
                    $qyLoginId = $type . date('YmdHi') . createRandomStr(5).$guide_about_data['from'];
                }
                if ($qyLoginId) {
                    $guide_about_data['randomNumber'] = $qyLoginId;
                }
                if ($property_id) {
                    $guide_about_data['business_id'] = $property_id;
                }
                $add_id = $db_village_qywx_guide_about->addOne($guide_about_data);
                if (empty($add_id)) {
                    fdump_api(['qyLogin-lineSelf添加记录失败:'.__LINE__, $property_id,$qyLoginId,$business_type,$guide_about_data, $db_village_qywx_guide_about->_sql(),$db_village_qywx_guide_about->getDbError()],'qyweixin/qyInstallErrLog',1);
                    return array('errcode' => 0, 'errmsg' => '添加记录失败');
                }
            }
            $state = "{$qyLoginId}";
            $redirect_url = $site_url . "/index.php?g=Index&c=Qywx&a=auth_login";
            $redirect_url = urlencode($redirect_url);
            fdump_api(['获取企业微信配置'.__LINE__,$corpid,$redirect_url,$state],'qyLogin111',1);
            // 第三方服务商在自己的网站中放置“企业微信应用授权”的入口，引导企业微信管理员进入应用授权页。授权页网址为:
            // https://open.work.weixin.qq.com/wwopen/sso/3rd_qrConnect?appid=ww100000a5f2191&redirect_uri=http%3A%2F%2Fwww.oa.com&state=web_login@gyoss9&usertype=admin
            $bind_url ="https://open.work.weixin.qq.com/wwopen/sso/3rd_qrConnect?appid={$corpid}&redirect_uri={$redirect_url}&state={$state}&usertype=admin";
            $arr = [
                'errcode' => 0,
                'errmsg' => '',
            ];
            $arr['url'] = $bind_url;
            fdump_api(['获取企业微信配置'.__LINE__,$bind_url],'qyLogin111',1);
            $provider_config = [
                'corpid' => $corpid,
            ];
            $arr['provider_config'] = $provider_config;
            if ($add_id) {
                $trusted_ip = $_SERVER['SERVER_ADDR'];
                $siteIp = GetHostByName($_SERVER['SERVER_NAME']);
                if ($siteIp=='127.0.0.1' && $trusted_ip) {
                    $siteIp = $trusted_ip;
                }
                $site_url = cfg('site_url');
                $domainName = str_replace('http://','',$site_url);
                $domainName = str_replace('https://','',$domainName);
                $ip = get_client_ip(0);
                $data = array(
                    'site_url' => cfg('site_url'),
                    'siteIp' => $siteIp,
                    'domainName' => $domainName,
                    'ip' => $ip,
                    'qyLoginId' => $qyLoginId,
                    'property_id' => $property_id,
                );
                $guide_about_data = [];
                $guide_about_data['param'] = serialize($data);
                $guide_about_data['param_url'] = '';
                $guide_about_data['param_result'] = serialize($arr);
                $guide_about_data['update_time'] = time();
                $where = [
                    'id' => $add_id
                ];
                $save_id = $db_village_qywx_guide_about->saveOne($where,$guide_about_data);
                if ($save_id!==false) {
                } else {
                    fdump_api(['qyLogin-lineSelf添加记录失败:'.__LINE__, $property_id,$qyLoginId,$business_type,$guide_about_data, $db_village_qywx_guide_about->_sql(),$db_village_qywx_guide_about->getDbError()],'qyweixin/qyRegisterErrLog',1);
                    return array('errcode' => 0, 'errmsg' => '添加记录失败');
                }
            }
            unset($arr['provider_config']);
            $arr['randomNumber']=$qyLoginId;
            $arr['login_url']=$this->post_url ."index.php?g=Index&c=Login&a=login_agreement&randomNumber=".$arr['randomNumber'];
            $arr['login_url']='';
            return $arr;
        } else {
            $trusted_ip = $_SERVER['SERVER_ADDR'];
            $siteIp = GetHostByName($_SERVER['SERVER_NAME']);
            if ($siteIp=='127.0.0.1' && $trusted_ip) {
                $siteIp = $trusted_ip;
            }
            $site_url = cfg('site_url');
            $domainName = str_replace('http://','',$site_url);
            $domainName = str_replace('https://','',$domainName);
            $ip = get_client_ip(0);
            $data = array(
                'site_url' => cfg('site_url'),
                'siteIp' => $siteIp,
                'domainName' => $domainName,
                'ip' => $ip,
                'qyLoginId' => $qyLoginId,
                'property_id' => $property_id,
            );
            $qyLoginUrl = $this->post_url ."index.php?g=Index&c=Qywx&a=qyLogin";
            $login_msg = http_request($qyLoginUrl,'POST', $data);
            if ($login_msg[0]==200){
                $login_msg=json_decode($login_msg[1],true);
            }
            if ($login_msg['url']) {
                $qyLoginId = $login_msg['qyLoginId'];
               // $db_village_qywx_guide_about = M('Village_qywx_guide_about');
                // 成功返回了 连接 做记录
                if ($property_id) {
                    $where = [
                        'is_del' => 0,
                        'from' => 0,
                        'business_type' => $business_type,
                        'business_id' => $property_id,
                        'type' => 'qyLoginPost',
                        'site_url' => $site_url,
                        'qyResult' => '',
                    ];
                } elseif ($qyLoginId) {
                    $property_id = 0;
                    $where = [
                        'is_del' => 0,
                        'from' => 0,
                        'business_type' => $business_type,
                        'randomNumber' => $qyLoginId,
                        'type' => 'qyLoginPost',
                        'site_url' => $site_url,
                        'qyResult' => '',
                    ];
                }
                $qywx_guide_about = $db_village_qywx_guide_about->getOne($where);
                if ($qywx_guide_about) {
                    $guide_about_data = [];
                    if ($qyLoginId && !$qywx_guide_about['randomNumber']) {
                        $guide_about_data['randomNumber'] = $qyLoginId;
                    }
                    if ($property_id && !$qywx_guide_about['business_id']) {
                        $guide_about_data['business_id'] = $property_id;
                    }
                    if ($siteIp && $siteIp!=$qywx_guide_about['siteIp']) {
                        $guide_about_data['siteIp'] = $siteIp;
                    }
                    if ($ip && $ip!=$qywx_guide_about['ip']) {
                        $guide_about_data['ip'] = $ip;
                    }
                    if ($domainName && $domainName!=$qywx_guide_about['domainName']) {
                        $guide_about_data['domainName'] = $domainName;
                    }
                    $param = serialize($data);
                    if ($param && $param!=$qywx_guide_about['param']) {
                        $guide_about_data['param'] = $param;
                    }
                    if ($qyLoginUrl && $qyLoginUrl!=$qywx_guide_about['param_url']) {
                        $guide_about_data['param_url'] = $qyLoginUrl;
                    }
                    $param_result = serialize($login_msg);
                    if ($param_result && $param_result!=$qywx_guide_about['param_result']) {
                        $guide_about_data['param_result'] = $param_result;
                    }
                    if (!empty($guide_about_data)) {
                        $guide_about_data['update_time'] = time();
                        $save_id = $db_village_qywx_guide_about->saveOne($where,$guide_about_data);
                        if ($save_id!==false) {
                        } else {
                            fdump_api(['qyLogin-linePost添加记录失败:'.__LINE__, $property_id,$qyLoginId,$business_type,$guide_about_data, $db_village_qywx_guide_about->_sql(),$db_village_qywx_guide_about->getDbError()],'qyweixin/qyInstallIdErrLog',1);
                            return array('errcode' => 0, 'errmsg' => '添加记录失败');
                        }
                    }
                } else {
                    $type = 'qyLoginPost';
                    $guide_about_data = [
                        'is_del' => 0,
                        'business_type' => $business_type,
                        'type' => $type,
                        'from' => 0,
                        'business_id' => $property_id,
                        'site_url' => $site_url?$site_url:'',
                        'siteIp' => $siteIp?$siteIp:'',
                        'ip' => $ip?$ip:'',
                        'domainName' => $domainName?$domainName:'',
                        'add_time' => time()
                    ];
                    if ($qyLoginId) {
                        $guide_about_data['randomNumber'] = $qyLoginId;
                    }
                    if ($property_id) {
                        $guide_about_data['business_id'] = $property_id;
                    }
                    $guide_about_data['param'] = serialize($data);
                    $guide_about_data['param_url'] = $qyLoginUrl;
                    $guide_about_data['param_result'] = serialize($login_msg);
                    $add_id = $db_village_qywx_guide_about->addOne($guide_about_data);
                    if (!$add_id) {
                        fdump_api(['qyLogin-linePost添加记录失败:'.__LINE__, $property_id,$qyLoginId,$business_type,$guide_about_data, $db_village_qywx_guide_about->_sql(),$db_village_qywx_guide_about->getDbError()],'qyweixin/qyInstallIdErrLog',1);
                        return array('errcode' => 0, 'errmsg' => '添加记录失败');
                    }
                }
            } else {
               fdump_api(['qyRegister-linePost请求返回异常:'.__LINE__, $property_id,$qyLoginId,$business_type,$qyLoginUrl,$data,$login_msg],'qyweixin/qyInstallIdErrLog',1);
            }
            $login_msg['randomNumber']=$login_msg['qyLoginId'];
            $login_msg['login_url']=$this->post_url ."index.php?g=Index&c=Login&a=login_agreement&randomNumber=".$login_msg['randomNumber'];
           //  print_r($login_msg);exit;
            return $login_msg;
        }
    }

    public function getDataConfig()
    {
        $service_provider_common_set = cfg('service_provider_common_set');
        $data_config = [];
        if (1==$service_provider_common_set) {
            $data_config['enterprise_wx_corpid'] =cfg('enterprise_wx_corpid');
            $data_config['enterprise_wx_provider_encodingaeskey'] = cfg('enterprise_wx_provider_encodingaeskey');
            $data_config['enterprise_wx_provider_secret'] = cfg('enterprise_wx_provider_secret');
            $data_config['enterprise_wx_provider_suiteid'] = cfg('enterprise_wx_provider_suiteid');
            $data_config['enterprise_wx_provider_token'] = cfg('enterprise_wx_provider_token');
            $data_config['service_provider_secret'] = cfg('service_provider_secret');
            $data_config['service_provider_token'] = cfg('service_provider_token');
            $data_config['service_provider_encodingaeskey'] = cfg('service_provider_encodingaeskey');
            $data_config['service_template_id'] = cfg('service_template_id');
            $where_suite_ticket = [
                'name' => 'enterprise_wx_suite_ticket'
            ];
            $db_config=new config();
            $SuiteTicket = $db_config->getOne($where_suite_ticket,'value');
            $SuiteTicket = trim($SuiteTicket['value']);
            $data_config['enterprise_wx_suite_ticket'] = $SuiteTicket;
        } else {
            $trusted_ip = $_SERVER['SERVER_ADDR'];
            $siteIp = GetHostByName($_SERVER['SERVER_NAME']);
            if ($siteIp=='127.0.0.1' && $trusted_ip) {
                $siteIp = $trusted_ip;
            }
            $site_url = cfg('site_url');
            $domainName = str_replace('http://','',$site_url);
            $domainName = str_replace('https://','',$domainName);
            $ip = get_client_ip(0);
            $data = array(
                'site_url' => cfg('site_url'),
                'siteIp' => $siteIp,
                'domainName' => $domainName,
                'ip' => $ip,
            );
            $getDataConfigUrl = $this->post_url ."index.php?g=Index&c=Qywx&a=getDataConfig";
            $getDataConfig =http_request($getDataConfigUrl,'POST', $data);
            $getDataConfig=json_decode($getDataConfig[1],true);
            if (isset($getDataConfig['errcode']) && $getDataConfig['errcode']) {
                return [];
            }
            $data_config = $getDataConfig;
        }
        return $data_config;
    }
}
