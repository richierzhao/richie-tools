<?php
/**
 * Created by PhpStorm.
 * Author: wanziyang
 * Date Time: 2020/5/20 14:35
 */

namespace app\community\controller;

use app\BaseController;

use app\community\model\service\AreaStreetService;
use app\community\model\service\HouseNewPorpertyService;
use app\community\model\service\HousePropertyService;
use app\community\model\service\HouseVillageService;
use app\community\model\service\PropertyAdminService;
use app\community\model\service\HouseAdminService;
use app\community\model\service\OrganizationStreetService;
use think\facade\Cache;
class CommunityBaseController extends BaseController{

    /**
     * 控制器登录用户信息
     * @var array
     */
    public $adminUser;

    /**
     * 控制器登录用户uid
     * @var int
     */
    public $_uid;

    /**
     * 控制器登录用户角色
     * @var int
     */
    public $login_role;

    /**
     * 普通物业管理员id
     */
    public $normal_admin_id=0;

    /**
     * @var bool
     */
    public $isHasNewBill = true;



    public function initialize()
    {
        parent::initialize();
        $userId = intval($this->request->log_uid);
        $login_role = intval($this->request->log_extends);
        if ($userId && $login_role) {
            switch($login_role){
                case '1':
                case '9':
                case '11':
                    // 获得用户信息
                    $worker_id=0;
                    //兼容街道员工表登录
                    if($this->request->log_uid && strpos($this->request->log_uid,'_')){
                        $userIdArr=explode('_',$this->request->log_uid);
                        $userId=$userIdArr['0'];
                        $worker_id=$userIdArr['1'];
                    }
                    $service_area_street = new AreaStreetService();
                    $user = $service_area_street->getAreaStreet(['area_id'=>$userId]);
                    $user['property_id'] = 0;
                    $user['village_id'] = 0;
                    $user['user_name']=$user['area_name'];
                    $user['street_worker']=array();
                    $user['worker_id']=$worker_id;
                    $user['log_uid']=$this->request->log_uid;
                    if(!empty($worker_id)){
                        $organizationStreetService=new OrganizationStreetService();
                        $whereArr=array('worker_id'=>$worker_id,'area_type'=>0);
                        $fieldStr='worker_id,work_num,work_name,work_phone,work_head,work_status,area_id,area_type,menus,village_ids';
                        $street_workers=$organizationStreetService->getMemberDetail($whereArr,$fieldStr);
                        if(!empty($street_workers)){
                            $user['street_worker']=$street_workers;
                        }
                    }
                    unset($user['pwd']);
                    break;
                case '3':
                    // 物业总管理员
                    // 用户信息
                    Cache::set('property_login_role', $login_role);
                    Cache::set('property_uid', $userId);
                    $serviceHouseProperty = new HousePropertyService();
                    $user = $serviceHouseProperty->getFind(['id'=>$userId]);
                    $user['property_id'] = $userId;
                    $user['village_id'] = 0;
                    $user['user_name']=$user['property_name'];
                    unset($user['password']);
                    break;
                case '4':
                    // 物业普通管理员
                    // 用户信息
                    Cache::set('property_login_role', $login_role);
                    Cache::set('property_uid', $userId);
                    $servicePropertyAdmin = new PropertyAdminService();
                    $user = $servicePropertyAdmin->getFind(['id'=>$userId]);
                    $this->normal_admin_id = $userId;
                    $user['village_id'] = 0;
                    $user['user_name']= $user['realname'] ? $user['realname'] : $user['account'];
                    unset($user['pwd']);
                    break;
                case '5':
                    $house_admin = new HouseAdminService();
                    $where['id'] = $userId;
                    $user = $house_admin->getFind($where);
                    if (!empty($user)) {
                        $user_info = $user->toArray();
                        if ($user_info && isset($user_info['village_id']) && $user_info['village_id']) {
                            $house_admin = new HouseVillageService();
                            $village_info = $house_admin->getHouseVillage($user_info['village_id'],'property_id');
                            if ($village_info && isset($village_info['property_id']) && $village_info['property_id']) {
                                $user['property_id'] = $village_info['property_id'];
                            }
                        }
                    }
                    $user['user_name']= $user['realname'] ? $user['realname'] : $user['account'];
                    unset($user['pwd']);
                    // 小区工作人员
                    break;
                case '6':
                    $house_admin = new HouseVillageService();
                    $service_house_village = new HouseVillageService();
                    $user = $house_admin->getHouseVillage($userId);
                    $admin_menus = $service_house_village->getHouseMenuNew(array('status'=>1),'id');
                    $power = array();
                    foreach ($admin_menus as $value) {
                        $power[] = $value['id'];
                    }
                    $user['user_name']='admin-';
                    if(!empty($user) && isset($user['village_name'])){
                        $user['user_name']= 'admin-'.$user['village_name'];
                    }
                    $user['menus'] = $power;
                    unset($user['pwd']);
                    // 系统后台登录的小区超级管理员账号
                    break;
                case '7':
                    $house_admin = new HouseVillageService();
                    $user = $house_admin->getHouseVillage($userId);
                    $user['user_name']= 'admin-'.$user['village_name'];
                    unset($user['pwd']);
                    // 物业后台登录的小区超级管理员账号
                    break;
                case '12':
                    $userId = $this->request->log_uid;
                    $info = explode('_',$userId);
                    $userId = intval($info[0]);
                    $this->normal_admin_id = intval($info[1]);
                    $house_admin = new HouseVillageService();
                    $servicePropertyAdmin = new PropertyAdminService();
                    $user = $house_admin->getHouseVillage($userId);
                    $propertyAdmin=$servicePropertyAdmin->getOnePropertyAdminAuth(['village_id'=>$userId,'admin_id'=>$this->normal_admin_id]);
                    if($propertyAdmin && !empty($propertyAdmin['menus'])){
                        $user['menus']=explode(',',$propertyAdmin['menus']);
                    }
                    $user['user_name']= 'admin-'.$user['village_name'];
                    unset($user['pwd']);
                    // 物业后台普通管理员身份登录的小区超级管理员账号
                    break;
                case '8':
                    // 物业总管理员
                    // 用户信息
                    $serviceHouseProperty = new HousePropertyService();
                    $user = $serviceHouseProperty->getFind(['id'=>$userId]);
                    $user['property_id'] = $userId;
                    $user['village_id'] = 0;

                    $user['user_name']= 'admin-'.$user['property_name'];

                    unset($user['password']);
                    // 系统后台登录物业账号
                    break;
                default:
                    $user = [];
                    break;
            }

            // 用户id
            $this->_uid = $userId;
            // 用户角色
            $this->login_role = $login_role;
            // 用户信息
            $this->adminUser = $user;
            // 登录参数刷新
            $this->refresh_ticket = trim($this->request->refresh_ticket);
            if(isset($this->adminUser['property_id']) && !empty($this->adminUser['property_id'])){
                (new HouseNewPorpertyService())->checkNewCharge($this->request,$this->adminUser['property_id']);
            }
        } else {
//            fdump_api(['登录数据缺失调用接口'.__LINE__,$_POST,$_GET,$_SERVER],'login/CommunityBaseControllerLog',1);
        }
    }
}