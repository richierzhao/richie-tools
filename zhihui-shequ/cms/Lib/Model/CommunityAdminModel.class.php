<?php

/**
 * v20 登录兼容原来的登录
 * Created by PhpStorm.
 * Author: wanziyang
 * Date Time: 2020/5/21 17:42
 */
class CommunityAdminModel extends Model
{
    /**
     * @author: wanziyang
     * @date_time: 2020/5/21 17:43
     * @param integer $id 登录id
     * @param integer $login_role 登录者身份
     * @return bool
     */
    public function v20Login($id,$login_role=1,$session_data = [],$is_return=false)
    {
        switch($login_role){
            case '1':
            case '9':
            case '11':
                // 街道/社区
                // 用户信息
                $house_area_street = M('Area_street')->where(['area_id'=> $id])->find();

                $house_area_street['show_account'] = '超级管理员';

                // 存储角色和id
                $house_area_street['sLoginRole'] = $login_role;
                $house_area_street['sLoginUid'] = $id;
                $house_area_street['sLoginType'] = 'community';
                if ($is_return) {
                    return $house_area_street;
                }
                session('house_street',$house_area_street);
                break;
            case '3':
                // 物业总管理员
                // 用户信息
                $house_property = M('House_property')->field(true)->where(array('id'=>$id))->find();
                $house_property['login_identify'] = 1;
                // 存储角色和id
                $house_property['sLoginRole'] = $login_role;
                $house_property['sLoginUid'] = $id;
                $house_property['show_account'] = $house_property['property_name']?$house_property['property_name']:'物业超级管理员';
                $house_property['sLoginType'] = 'house_property';
                if ($is_return) {
                    return $house_property;
                }
                session('property',$house_property);
                $data_property['id'] = $house_property['id'];
                $data_property['last_time'] = $_SERVER['REQUEST_TIME'];
                M('House_property')->data($data_property)->save();
                break;
            case '4':
                // 物业普通管理员
                // 用户信息
                $database_property = D('Property_admin');
                $condition_house['id'] = $id;
                $now_role = $database_property->where($condition_house)->find();
                $data_house = array();
                $data_house['id'] = $now_role['id'];
                $data_house['login_count'] = $now_role['login_count'] + 1;
                $data_house['last_ip'] = get_client_ip(0);;
                $data_house['last_time'] = $_SERVER['REQUEST_TIME'];
                $database_property->data($data_house)->save();
                $house_property = M('House_property')->field(true)->where(array('id'=>$now_role['property_id']))->find();
                $house_property['login_identify'] = 2;
                $house_property['menus'] = explode(',',$now_role['menus']);
                $house_property['role_id'] = 4;
                $house_property['admin_id'] = $id;
                // 存储角色和id
                $house_property['sLoginRole'] = $login_role;
                $house_property['sLoginUid'] = $id;
                $house_property['show_account'] = $now_role['realname']?$now_role['realname']:$now_role['account'];
                $house_property['sLoginType'] = 'house_admin_property';
                if ($is_return) {
                    return $house_property;
                }
                session('property',$house_property);
                break;
            case '5':
                $database_house = D('House_village');
                $database_house_admin = D('House_admin');
                $condition_house['id'] = $id;
                $now_role = $database_house_admin->get_info_one($condition_house);
                $now_house = $database_house->field(true)->where(array('village_id'=>$now_role['village_id']))->find();
                $now_house['menus'] = explode(',', $now_role['menus']);
                $now_house['user_name'] = $now_role['realname'] ? $now_role['realname'] : $now_role['account'];
                $now_house['role_id'] = $now_role['id'];
                $now_house['login_village'] = 3;
                // 存储角色和id
                $now_house['sLoginRole'] = $login_role;
                $now_house['sLoginUid'] = $id;
                $now_house['show_account'] = $now_role['realname']?$now_role['realname']:$now_role['account'];
                $now_house['sLoginType'] = 'house_admin';
                if ($is_return) {
                    return $now_house;
                }
                $now_house['house_admin_wid']=$now_role['wid'];
                session('house',$now_house);
                // 小区工作人员
                break;
            case '6':
                $database_house = D('House_village');
                $now_house = $database_house->field(true)->where(array('village_id'=>$id))->find();
                $admin_menus = D('House_menu_new')->field(true)->where(array('status'=>1))->select();
                $menus = array();
                foreach ($admin_menus as $value) {
                    $menus[] = $value['id'];
                }
                $now_house['menus'] = $menus;
                $now_house['user_name'] = $now_house['village_name'] ? $now_house['village_name'] : $now_house['account'];
                $now_house['role_id'] = 0;
                $now_house['is_system'] = 1;
                // 存储角色和id
                $now_house['sLoginRole'] = $login_role;
                $now_house['sLoginUid'] = $id;
                $now_house['show_account'] = $now_house['village_name']?$now_house['village_name']:'小区超级管理员';
                $now_house['sLoginType'] = 'house_admin';
                if ($is_return) {
                    return $now_house;
                }
                session('house',$now_house);
                // 小区工作人员
                break;
            case '7':
                $database_house = D('House_village');
                $now_house = $database_house->field(true)->where(array('village_id'=>$id))->find();
                $admin_menus = D('House_menu_new')->field(true)->where(array('status'=>1))->select();
                $menus = array();
                foreach ($admin_menus as $value) {
                    $menus[] = $value['id'];
                }
                $now_house['menus'] = $menus;
                $now_house['user_name'] = $now_house['village_name'] ? $now_house['village_name'] : $now_house['account'];
                $now_house['role_id'] = 0;
                $now_house['is_system'] = 2;
                // 存储角色和id
                $now_house['sLoginRole'] = $login_role;
                $now_house['sLoginUid'] = $id;
                $now_house['show_account'] = $now_house['village_name']?$now_house['village_name']:'小区超级管理员';
                $now_house['sLoginType'] = 'house_admin';
                if ($is_return) {
                    return $now_house;
                }
                session('house',$now_house);
                // 小区工作人员
                break;
            case '12':
                $info = explode('_',$id);
                $id = intval($info[0]);
                $database_house = D('House_village');
                $now_house = $database_house->field(true)->where(array('village_id'=>$id))->find();
                $admin_menus = D('House_menu_new')->field(true)->where(array('status'=>1))->select();
                $menus = array();
                foreach ($admin_menus as $value) {
                    $menus[] = $value['id'];
                }
                $now_house['menus'] = $menus;
                $now_house['user_name'] = $now_house['village_name'] ? $now_house['village_name'] : $now_house['account'];
                $now_house['role_id'] = 0;
                $now_house['is_system'] = 3;
                // 存储角色和id
                $now_house['sLoginRole'] = $login_role;
                $now_house['sLoginUid'] = $id;
                $now_house['show_account'] = $now_house['user_name'];
                $now_house['sLoginType'] = 'house_property';
                if ($is_return) {
                    return $now_house;
                }
                session('house',$now_house);
                // 物业普通管理员-》小区工作人员
                break;
            case '8':
                // 物业总管理员 系统后台点击进入
                // 用户信息
                $house_property = M('House_property')->field(true)->where(array('id'=>$id))->find();
                $house_property['login_identify'] = 1;
                // 存储角色和id
                $house_property['sLoginRole'] = $login_role;
                $house_property['sLoginUid'] = $id;
                $house_property['show_account'] = $house_property['property_name']?$house_property['property_name']:'物业总管理员';
                $now_house['sLoginType'] = 'house_property';
                if ($is_return) {
                    return $house_property;
                }
                session('property',$house_property);
                $data_property['id'] = $house_property['id'];
                $data_property['last_time'] = $_SERVER['REQUEST_TIME'];
                M('House_property')->data($data_property)->save();
                break;
            case '61':
                // 物业总管理员 物业授权进入
                // 用户信息
                $house_property = M('House_property')->field(true)->where(array('id'=>$id))->find();
                $house_property['login_identify'] = 1;
                // 标记企业微信登陆
                $house_property['isQywx'] = 1;
                // 存储角色和id
                $house_property['sLoginRole'] = $login_role;
                $house_property['sLoginUid'] = $id;
                $house_property['show_account'] = $house_property['property_name']?$house_property['property_name']:'物业总管理员';
                $now_house['sLoginType'] = 'house_property';
                if ($is_return) {
                    return $house_property;
                }
                session('property',$house_property);
                $data_property['id'] = $house_property['id'];
                $data_property['last_time'] = $_SERVER['REQUEST_TIME'];
                M('House_property')->data($data_property)->save();
                break;
            default:
                return true;
                break;
        }
        return true;
    }
}