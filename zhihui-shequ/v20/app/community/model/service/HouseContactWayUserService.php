<?php
/**
 *======================================================
 * Created by : PhpStorm
 * User: zhanghan
 * Date: 2021/11/5
 * Time: 14:38
 *======================================================
 */

namespace app\community\model\service;


use app\community\model\db\HouseContactWayUser;
use app\community\model\db\HouseVillageUserBind;
use app\community\model\db\User;
use app\community\model\db\WeixinBind;
use app\community\model\db\WeixinBindUser;
use app\community\model\service\HouseVillageService;

class HouseContactWayUserService
{
    /**
     * 获取企业微信客户详情
     * @param $userId
     * @param string $field
     * @return array|\think\Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getUserBindInfo($userId,$bind_id,$field = '*'){
        // 查询用户企业微信信息
        $where_user = [];
        $where_user[] = ['ExternalUserID', '=', $userId];
        $where_user[] = ['status', '=', 1];
        $houseContactWayUserService = new HouseContactWayUser();
        $data = $houseContactWayUserService->getOne($where_user,$field);
        if(!empty($data)){
            $data = $data->toArray();
        }

        // 获取其他相关信息
        $where_user_bind = [];
        $where_user_bind[] = ['pigcms_id', '=', $bind_id];
        $house_village_user_bind = new HouseVillageUserBind();
        $userInfo = $house_village_user_bind->getUserBindInfo($where_user_bind,'u.nickname,hvb.pigcms_id,hvb.phone,hvb.address,hvb.village_id,hvb.uid,hvb.single_id,hvb.layer_id,hvb.floor_id,hvb.vacancy_id');
        if(!empty($userInfo)){
            $userInfo = $userInfo->toArray();
        }
        // 地址
        $houseVillageService = new HouseVillageService();
        $address = $houseVillageService->getSingleFloorRoom($userInfo['single_id'],$userInfo['floor_id'],$userInfo['layer_id'],$userInfo['vacancy_id'],$userInfo['village_id']);
        $userInfo['address'] = !empty($address) ? $address : $userInfo['address'];

        // 小区名称
        $db_house_village_service = new HouseVillageService();
        $village = $db_house_village_service->getHouseVillage($userInfo['village_id'],'village_name');
        $userInfo['village_name'] = '';
        if(!empty($village)){
            $userInfo['village_name'] = $village['village_name'];
        }
        $userInfo['name'] = (isset($enterprise_wx_userInfo['external_contact']['name']) && !empty($enterprise_wx_userInfo['external_contact']['name'])) ? $enterprise_wx_userInfo['external_contact']['name'] : $data['name'];
        $userInfo['avatar'] = (isset($enterprise_wx_userInfo['external_contact']['avatar']) && !empty($enterprise_wx_userInfo['external_contact']['avatar'])) ? $enterprise_wx_userInfo['external_contact']['avatar'] : $data['avatar'];
        $userInfo['gender'] = (isset($enterprise_wx_userInfo['external_contact']['gender']) && !empty($enterprise_wx_userInfo['external_contact']['gender'])) ? $enterprise_wx_userInfo['external_contact']['gender'] : $data['gender'];
        $userInfo['customer_id'] = $data['customer_id'];
        $userInfo['enterprise_wx_userInfo'] = $enterprise_wx_userInfo;
        return $userInfo;
    }

    /**
     * 获取企业微信通过联系我添加人员相关信息
     * @param $userId
     * @param string $field
     * @return array
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function gethouseContactWayUser($userId,$field='customer_id,UserID,ExternalUserID,property_id'){
        $houseContactWayUserService = new HouseContactWayUser();
        $enterpriseWeChat = new EnterpriseWeChatService();

        $where_user = [];
        $where_user[] = ['ExternalUserID', '=', $userId];
        $where_user[] = ['status', '=', 1];
        $where_user[] = ['property_id', '>', 0];
        // 获取物业信息
        $houseContactWayUser = $houseContactWayUserService->getOne($where_user,$field);
        $data = [];
        if($houseContactWayUser && !$houseContactWayUser->isEmpty()){
            $data = $houseContactWayUser->toArray();
            if(empty($data['uid'])){

                // 获取企业微信客户信息
                $enterprise_wx_userInfo = $enterpriseWeChat->getExternalUserInfo($data['property_id'],$userId);
                fdump_api(['$enterprise_wx_userInfo' => $enterprise_wx_userInfo],'chatSidebar/gethouseContactWayUser',1);
                if(isset($enterprise_wx_userInfo['external_contact'])){
                    $param = [];
                    $param['last_time'] = time();
                    // 企微名
                    if(!empty($enterprise_wx_userInfo['external_contact']['name'])){
                        $param['name'] = $enterprise_wx_userInfo['external_contact']['name'];
                    }
                    // 企微头像
                    if(!empty($enterprise_wx_userInfo['external_contact']['avatar'])){
                        $param['avatar'] = $enterprise_wx_userInfo['external_contact']['avatar'];
                    }
                    // 性别
                    if(!empty($enterprise_wx_userInfo['external_contact']['gender'])){
                        $param['gender'] = $enterprise_wx_userInfo['external_contact']['gender'];
                    }
                    // 通过unionID查询用户uid
                    if(!empty($enterprise_wx_userInfo['external_contact']['unionid'])){
                        // 判断物业是否绑定公众号
                        $weixin_bind = new WeixinBind();
                        $wb_where = [];
                        $wb_where[] = ['mer_id','=',$data['property_id']];
                        $res = $weixin_bind->getFind($wb_where,'pigcms_id');
                        if(empty($res)){
                            // 物业没有绑定公众号
                            $user = new User();
                            $where = [];
                            $where[] = ['union_id','=',$enterprise_wx_userInfo['external_contact']['unionid']];
                            // 通过 openID 查询 uid
                            $userInfo = $user->getOne($where,'uid');
                            if($userInfo && !$userInfo->isEmpty()){
                                $userInfo = $userInfo->toArray();
                                $param['uid'] = $userInfo['uid'];
                                $data['uid'] = $userInfo['uid'];
                            }
                        }else{
                            // 物业绑定公众号
                            $weixin_bind_user = new WeixinBindUser();
                            $where = [];
                            $where[] = ['union_id','=',$enterprise_wx_userInfo['external_contact']['unionid']];
                            // 通过 openID 查询 uid
                            $userInfo = $weixin_bind_user->getFind($where,'uid');
                            if(!empty($userInfo)){
                                $param['uid'] = $userInfo['uid'];
                                $data['uid'] = $userInfo['uid'];
                            }
                        }
                    }
                    // 回填数据
                    $houseContactWayUserService->updateWxInfo($where_user,$param);
                }
            }
        }
        return $data;
    }
}