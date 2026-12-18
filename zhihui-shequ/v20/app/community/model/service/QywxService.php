<?php


namespace app\community\model\service;
use app\community\model\db\HouseEnterpriseWxBind;
use app\community\model\db\AccessTokenCommonExpires;
use app\community\model\db\HouseWorker;
use app\community\model\db\VillageQywxAgent;
use app\common\model\db\Config as ConfigModel;

use net\Http as Http;
use error_msg\GetErrorMsg;

class QywxService
{
    private $db_house_enterprise_wx_bind = '';
    private $db_access_token_common_expires = '';
    private $qy_type = 'contact_way';
    private $base_url = 'https://qyapi.weixin.qq.com/cgi-bin';

    public function __construct()
    {
        $this->db_house_enterprise_wx_bind = new HouseEnterpriseWxBind();
        $this->db_access_token_common_expires = new AccessTokenCommonExpires();
    }

    /**
     * 获取企业微信access_token
     * @author lijie
     * @date_time 2021/03/19
     * @param int $property_id
     * @param string $type
     * @return bool|mixed
     */
    public function getQywxAccessToken($property_id=0,$type='contact_way',$param=[]) {
        if(!$property_id)
            return false;
        $whereEnterpriseWxBind = [];
        $whereEnterpriseWxBind[] = ['bind_type','=',0];
        $whereEnterpriseWxBind[] = ['bind_id','=',$property_id];
        $qywxBind = $this->db_house_enterprise_wx_bind->getOne($whereEnterpriseWxBind,'corpid,wx_provider_suiteid,permanent_code,contact_way_secret');
        if (!empty($qywxBind)) {
            $qywxBind = $qywxBind->toArray();
        } else {
            fdump_api('获取企业微信access_token错误 对应对象未绑定企业微信》》'.__LINE__,'qyweixin/get_qy_token_err_log',true);
            fdump_api($property_id,'qyweixin/get_qy_token_err_log',true);
            fdump_api($type,'qyweixin/get_qy_token_err_log',true);
            fdump_api($qywxBind,'qyweixin/get_qy_token_err_log',true);
            return false;
        }
        $corpid = $qywxBind['corpid'];
        $now_time = intval(time());
        $service_config = new ConfigService();
        if($type == 'enterprise_wx_provider'){
            $enterprise_wx_corpid_info = $service_config->get_config('enterprise_wx_corpid','value');
            $enterprise_wx_provider_suiteid_info = $service_config->get_config('enterprise_wx_provider_suiteid','value');
            $enterprise_wx_provider_secret_info = $service_config->get_config('enterprise_wx_provider_secret','value');
            $wx_provider_corpid = $enterprise_wx_corpid_info['value'];
            $wx_provider_suiteid = $enterprise_wx_provider_suiteid_info['value'];
            $enterprise_wx_provider_secret = $enterprise_wx_provider_secret_info['value'];
            $qy_type = 'enterprise_wx_provider';
            $where_access_token = [
                'type' => $qy_type,
                'access_id' =>$corpid.'_suiteid_'.$qywxBind['wx_provider_suiteid'],
            ];
            $access_token_info = $this->db_access_token_common_expires->getOne($where_access_token);
            $now = time();
            // 过期时间  向前1800秒 提前刷新
            if ($access_token_info && intval($access_token_info['access_token_expire']) > intval($now + 1800)) {
                return $access_token_info['access_token'];
            }
            // 获取 获取第三方应用凭证
            $where_suite_token = [
                'type' =>'suite_access_token',
                'access_id' =>$wx_provider_corpid.'_suiteid_'.$wx_provider_corpid,
            ];
            $suite_token_data = $this->db_access_token_common_expires->getOne($where_suite_token);
            $now = time();
            if ($suite_token_data && intval($suite_token_data['access_token_expire']) > intval($now + 1800)) {
                $suite_access_token = $suite_token_data['access_token'];
            } else {
                $suite_access_token_url = $this->base_url . '/service/get_suite_token';
                $enterprise_wx_suite_ticket_info = $service_config->get_config('enterprise_wx_suite_ticket','value');
                $enterprise_wx_suite_ticket = $enterprise_wx_suite_ticket_info['value'];
                $data = [
                    'suite_id' => $wx_provider_suiteid,
                    'suite_secret' => $enterprise_wx_provider_secret,
                    'suite_ticket' => $enterprise_wx_suite_ticket
                ];
                $suite_token = Http::curlQyWxPost($suite_access_token_url,json_encode($data));
                if (!empty($suite_token['errcode'])) {
                    fdump_api('获取第三方应用凭证错误》》'.__LINE__,'qyweixin/get_suite_token_err_log',true);
                    fdump_api($suite_access_token_url,'qyweixin/get_suite_token_err_log',true);
                    fdump_api($property_id,'qyweixin/get_suite_token_err_log',true);
                    fdump_api($type,'qyweixin/get_suite_token_err_log',true);
                    fdump_api(json_encode($data),'qyweixin/get_suite_token_err_log',true);
                    fdump_api($suite_token,'qyweixin/get_suite_token_err_log',true);
                    return false;
                }
                fdump_api('获取suite_access_token>>>'.__LINE__,'qyweixin/suite_token_log',1);
                fdump_api($suite_access_token_url,'qyweixin/suite_token_log',1);
                fdump_api($data,'qyweixin/suite_token_log',1);
                fdump_api($suite_token,'qyweixin/suite_token_log',1);
                $suite_access_token = $suite_token['suite_access_token'];
                if ($suite_access_token) {
                    $set = array(
                        'access_token' => $suite_access_token,
                        'access_token_expire' => $suite_token['expires_in'] + $now_time,
                    );
                    if ($suite_token_data) {
                        $this->db_access_token_common_expires->saveOne($where_suite_token,$set);
                    } else {
                        $set['type'] = 'suite_access_token';
                        $set['access_id'] = $corpid.'_suiteid_'.$qywxBind['wx_provider_suiteid'];
                        $this->db_access_token_common_expires->addOne($set);
                    }
                }
            }
            if ($suite_access_token) {
                // 获取企业凭证
                $get_corp_token_url = $this->base_url . '/service/get_corp_token?suite_access_token='.$suite_access_token;
                $data = [
                    'auth_corpid' => $corpid,
                    'permanent_code' => $qywxBind['permanent_code']
                ];
                $corp_token_data = Http::curlQyWxPost($get_corp_token_url,json_encode($data));
                fdump_api('获取企业凭证>>>'.__LINE__,'qyweixin/corp_token_data_log',1);
                fdump_api($get_corp_token_url,'qyweixin/corp_token_data_log',1);
                fdump_api($data,'qyweixin/corp_token_data_log',1);
                fdump_api($corp_token_data,'qyweixin/corp_token_data_log',1);
                if (empty($corp_token_data['errcode'])) {
                    $set = array(
                        'access_token' => $corp_token_data['access_token'],
                        'expires_in' => $corp_token_data['expires_in'] + $now_time,
                    );
                    $this->db_house_enterprise_wx_bind->updateThis($whereEnterpriseWxBind,$set);
                    // 公用表格中记录下
                    $set = array(
                        'access_token' => $corp_token_data['access_token'],
                        'access_token_expire' => $corp_token_data['expires_in'] + $now_time,
                    );
                    if ($access_token_info) {
                        $this->db_access_token_common_expires->saveOne($where_access_token,$set);
                    } else {
                        $set['type'] = $qy_type;
                        $set['access_id'] = $corpid.'_suiteid_'.$qywxBind['wx_provider_suiteid'];
                        $this->db_access_token_common_expires->addOne($set);
                    }
                    return $corp_token_data['access_token'];
                } else {
                    fdump_api('获取获取企业凭证错误》》'.__LINE__,'qyweixin/get_corp_token_err_log',true);
                    fdump_api($property_id,'qyweixin/get_corp_token_err_log',true);
                    fdump_api($type,'qyweixin/get_corp_token_err_log',true);
                    fdump_api($qywxBind,'qyweixin/get_corp_token_err_log',true);
                    fdump_api($data,'qyweixin/get_corp_token_err_log',true);
                    fdump_api($corp_token_data,'qyweixin/get_corp_token_err_log',true);
                    return false;
                }
            } else{
                fdump_api('获取第三方应用凭证错误》》'.__LINE__,'qyweixin/get_suite_token_err_log',true);
                fdump_api($property_id,'qyweixin/get_suite_token_err_log',true);
                fdump_api($type,'qyweixin/get_suite_token_err_log',true);
                fdump_api($qywxBind,'qyweixin/get_suite_token_err_log',true);
                fdump_api($data,'qyweixin/get_suite_token_err_log',true);
                fdump_api($suite_token_data,'qyweixin/get_suite_token_err_log',true);
                return false;
            }

        }elseif ($type == 'contact_way'){
            if (isset($qywxBind['contact_way_secret']) && $qywxBind['contact_way_secret']) {
                $corpid = trim($qywxBind['corpid']);
                $corpsecret = trim($qywxBind['contact_way_secret']);
            } else {
                $enterprise_wx_corpid_info = $service_config->get_config('enterprise_wx_corpid','value');
                $corpid = $enterprise_wx_corpid_info['value'];
                $corpsecret = cfg('contact_way_secret');
            }
            $qy_type = $this->qy_type;
        } elseif ($type == 'content_engine') {
            $qy_type = 'content_engine';
            if (isset($param['secret']) && $param['secret']) {
                $corpsecret = $param['secret'];
            } else {
                $where_qywx_agent = [];
                $dbVillageQywxAgent = new VillageQywxAgent();
                $where_qywx_agent[] = ['property_id', '=', $property_id];
                $where_qywx_agent[] = ['type', '=', 0];
                $where_qywx_agent[] = ['agentid', '<>', ''];
                $where_qywx_agent[] = ['secret', '<>', ''];
                $where_qywx_agent[] = ['is_close', '=', 0];
                $agent_info = $dbVillageQywxAgent->getOne($where_qywx_agent);
                if (!empty($agent_info)) {
                    $agent_info = $agent_info->toArray();
                    $corpsecret = $agent_info['secret'];
                } else {
                    return false;
                }
            }
        }
        $where_access_token = [
            'type' =>$qy_type,
            'access_id' =>$corpid.'_'.$corpsecret,
        ];
        $access_token_info = $this->db_access_token_common_expires->getOne($where_access_token);
        $now = time();
        // 过期时间  向前1800秒 提前刷新
        if ($access_token_info && intval($access_token_info['access_token_expire']) > intval($now + 1800)) {
            return $access_token_info['access_token'];
        } else {
            // 如果不存在或者过期  重新获取
            $url = $this->base_url."/gettoken?corpid={$corpid}&corpsecret={$corpsecret}";
            $result = Http::curlGet($url);
            if (!is_array($result)) {
                $result = json_decode($result,true);
            }
            if (empty($result['errcode'])) {
                $set = array(
                    'access_token' => $result['access_token'],
                    'access_token_expire' => $result['expires_in'] + $now,
                );
                if ($access_token_info) {
                    $this->db_access_token_common_expires->saveOne($where_access_token,$set);
                } else {
                    $set['type'] = $qy_type;
                    $set['access_id'] = $corpid.'_'.$corpsecret;
                    $this->db_access_token_common_expires->addOne($set);
                }
                return $result['access_token'];
            }
            //return array('errcode' => $result['errcode'], 'errmsg' => $result['errmsg']);
            return false;
        }

    }


    /**
     * Notes: 获取 客户联系「联系我」 二维码相关信息
     * @param $property_id
     * @param $work_arr
     * @param array $param
     * @return array
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @author: wanzy
     * @date_time: 2021/3/24 15:36
     */
    public function contactWay($property_id, $work_arr, $param=[]) {
        if (empty($work_arr) || !$property_id) {
            $qr_info = [
                'config_id' => '',
                'qr_code' => '',
                'errcode' => '-1003',
                'errmsg' =>'参数缺失',
            ];
            return $qr_info;
        }
        $dbHouseWorker = new HouseWorker();
        $where_work = [];
        $where_work[] = ['wid','in',$work_arr];
        $where_work[] = ['status','=',1];
        $where_work[] = ['qy_id','<>',''];
        $where_work[] = ['qy_status','=',1];
        $work_field = 'wid,name,qy_id';
        $work_list = $dbHouseWorker->getWorkList($where_work,'', $work_field);
        if (empty($work_list)) {
            $qr_info = [
                'config_id' => '',
                'qr_code' => '',
                'errcode' => '-1002',
                'errmsg' =>'工作人员信息获取失败',
            ];
            return $qr_info;
        }
        $access_token = $this->getQywxAccessToken($property_id);
        if (!$access_token) {
            $qr_info = [
                'config_id' => '',
                'qr_code' => '',
                'errcode' => '-1001',
                'errmsg' =>'token获取失败',
            ];
            return $qr_info;
        }

        $work_list = $work_list->toArray();
        $user = [];
        foreach ($work_list as $val) {
            $user[] = $val['qy_id'];
        }
        if (isset($param['remark']) && $param['remark']) {
            $remark = $param['remark'];
        } else {
            $remark = '';
        }
        if (isset($param['state']) && $param['state']) {
            $state = $param['state'];
        } else {
            $state = '';
        }
        if (isset($param['skip_verify']) && !$param['skip_verify']) {
            $skip_verify = false;
        } else {
            $skip_verify = true;
        }

        // type 联系方式类型,1-单人, 2-多人
        // scene 场景，1-在小程序中联系，2-通过二维码联系
        // remark 联系方式的备注信息，用于助记，不超过30个字符
        // skip_verify 外部客户添加时是否无需验证，默认为true
        // state 企业自定义的state参数，用于区分不同的添加渠道，在调用“获取外部联系人详情”时会返回该参数值，不超过30个字符
        // user 使用该联系方式的用户userID列表，在type为1时为必填，且只能有一个
        // is_temp 是否临时会话模式，true表示使用临时会话模式，默认为false

        $data = [
            'type' => 2,
            'scene' => 2,
            'remark' => $remark,
            'skip_verify' => $skip_verify,
            'state' => $state,
            'user' => $user,
            'is_temp'=> false
        ];
        if (isset($param['type']) && $param['type']=='village_qywx_channel_code') {
            $contact_way_json = md5(json_encode($data,true));
        } else {
            $contact_way_json = '';
        }
        if (isset($param['config_id']) && $param['config_id']) {
            unset($data['type']);
            unset($data['scene']);
            $data['config_id'] = $param['config_id'];
            $contact_way_url = $this->base_url.'/externalcontact/update_contact_way?access_token='.$access_token;
        } else {
            $contact_way_url = $this->base_url.'/externalcontact/add_contact_way?access_token='.$access_token;
        }
        $contact_way_data = Http::curlQyWxPost($contact_way_url,json_encode($data));
        fdump_api('请求获取>>>'.__LINE__,'qyweixin/v20_contact_way_data_log',1);
        fdump_api($contact_way_url,'qyweixin/v20_contact_way_data_log',1);
        fdump_api($data,'qyweixin/v20_contact_way_data_log',1);
        fdump_api($contact_way_data,'qyweixin/v20_contact_way_data_log',1);
        if (!is_array($contact_way_data)) {
            $contact_way_data = json_decode($contact_way_data,true);
        }
        if (!$contact_way_data['errcode']) {
            if (isset($contact_way_data['config_id']) && $contact_way_data['config_id']) {
                $config_id = $contact_way_data['config_id'];
                $qr_code = $contact_way_data['qr_code'];
                $qr_info = [
                    'config_id' => $config_id,
                    'qr_code' => $qr_code,
                    'errcode' => 0,
                    'errmsg' => '',
                    'contact_way_json' => $contact_way_json
                ];
            } elseif (isset($data['config_id']) && $data['config_id'] && isset($data['code_url']) && $data['code_url']) {
                $config_id = $data['config_id'];
                $qr_code = $data['code_url'];
                $qr_info = [
                    'config_id' => $config_id,
                    'qr_code' => $qr_code,
                    'errcode' => 0,
                    'errmsg' => '',
                    'contact_way_json' => $contact_way_json
                ];
            } elseif (isset($data['config_id']) && $data['config_id']) {
                $config_id = $data['config_id'];
                $qr_info = [
                    'config_id' => $config_id,
                    'qr_code' => '',
                    'errcode' => 0,
                    'errmsg' => '',
                    'contact_way_json' => $contact_way_json
                ];
            } else {
                $qr_info = [
                    'config_id' => '',
                    'qr_code' => '',
                    'errcode' => 0,
                    'errmsg' => '',
                    'contact_way_json' => $contact_way_json
                ];
            }
            return $qr_info;
        } else {
            $errmsg = GetErrorMsg::qiyeErrorCode($contact_way_data['errcode']);
            if (!$errmsg) {
                $errmsg = isset($contact_way_data['errmsg']) ? $contact_way_data['errmsg'] :'';
            }
            $qr_info = [
                'config_id' => '',
                'qr_code' => '',
                'errcode' => $contact_way_data['errcode'],
                'errmsg' => $errmsg,
                'real_errmsg' => isset($contact_way_data['real_errmsg']) ? $contact_way_data['real_errmsg'] :'',
            ];
            return $qr_info;
        }
    }

    // 暂时不行 不允许服务商操作非服务商应用
    public function getAgentDetail($property_id, $agentid, $secret='') {
        $type = 'content_engine';
        $param = [];
        if ($secret) {
            $param['secret'] = $secret;
        }
        $access_token = $this->getQywxAccessToken($property_id,$type, $param);
        if ($access_token) {
            $agent_get_url = $this->base_url.'/agent/get?access_token='.$access_token.'&agentid='.$agentid;
            $agent_get_data = Http::curlGet($agent_get_url);
            if (!is_array($agent_get_data)) {
                $agent_get_data = json_decode($agent_get_data,true);
            }
            return $agent_get_data;
        } else {
            return $access_token;
        }
    }

    /**
     * Notes: 获取线上企业微信应用 并予以记录
     * @param int $property_id 物业id
     * @param int $is_save 存储对象
     * 1 全部存储并实时变更 2 单独存储更新自建应用  3 单独存储更新三方应用  4 单独存储更新系统应用
     * @return array|mixed
     * @throws \think\Exception
     * @author: wanzy
     * @date_time: 2021/4/2 16:45
     */
    public function getQywxAgentList($property_id, $is_save=1) {
        $type = 'enterprise_wx_provider';
        $access_token = $this->getQywxAccessToken($property_id,$type);
        if ($access_token) {
            $agent_list_url = $this->base_url.'/agent/list?access_token='.$access_token;
            $agent_list_data = Http::curlGet($agent_list_url);
            if (!is_array($agent_list_data)) {
                $agent_list_data = json_decode($agent_list_data,true);
            }
            if (!$agent_list_data['errcode']) {
                // 系统应用
                $systemApply = [];
                // 三方应用
                $threeApply = [];
                // 自建应用
                $buildApply = [];
                $agentlist = $agent_list_data['agentlist'];
                // 记录可能写入数据
                $add_data = [];
                $save_data = [];
                //如果需要记录 查询下当前现有应用
                $dbVillageQywxAgent = new VillageQywxAgent();
                $agent_list = $dbVillageQywxAgent->getSome([],'id,agentid');
                $agent_arr = [];
                if (!empty($agent_list)) {
                    $agent_list = $agent_list->toArray();
                    foreach ($agent_list as $v) {
                        $agent_arr[$v['agentid']] = $v['id'];
                    }
                }
                $now_time = time();

                foreach ($agentlist as $val) {
                    $msg = [];
                    if (isset($val['type']) && 2==$val['type']) {
                        $systemApply[] = $val;
                        // 4 单独存更新储系统应用
                        if (4==$is_save) {
                            if (isset($val['agentid']) && $val['agentid']) {
                                $msg['agentid'] = $val['agentid'];
                            }
                            if (isset($val['name']) && $val['name']) {
                                $msg['name'] = $val['name'];
                            }
                            if (isset($val['square_logo_url']) && $val['square_logo_url']) {
                                $msg['square_logo_url'] = $val['square_logo_url'];
                            }
                            if (isset($val['description']) && $val['description']) {
                                $msg['description'] = $val['description'];
                            } else {
                                $msg['description'] = '';
                            }
                            if (isset($val['groupid']) && $val['groupid']) {
                                $msg['groupid'] = $val['groupid'];
                            } else {
                                $msg['groupid'] = 0;
                            }
                            if (isset($val['is_close'])) {
                                $msg['is_close'] = $val['is_close'] ? 1 : 0;
                            }
                            if (isset($val['suiteid']) && $val['suiteid']) {
                                $msg['suiteid'] = $val['suiteid'];
                            }
                            if (isset($val['type'])) {
                                $msg['type'] = $val['type'];
                            }
                            if (isset($val['order'])) {
                                $msg['order'] = $val['order'];
                            }
                            if (!empty($agent_arr) && isset($val['agentid']) && $val['agentid'] && $agent_arr[$val['agentid']]) {
                                $msg['id'] = $agent_arr[$val['agentid']];
                                $msg['last_time'] = $now_time;
                                $save_data[] = $msg;
                            } else {
                                $msg['bind_time'] = $now_time;
                                $add_data[] = $msg;
                            }
                        }
                    } elseif (isset($val['type']) && 1==$val['type']) {
                        $threeApply[] = $val;
                        // 3 单独存储更新三方应用
                        if (3==$is_save) {
                            if (isset($val['agentid']) && $val['agentid']) {
                                $msg['agentid'] = $val['agentid'];
                            }
                            if (isset($val['name']) && $val['name']) {
                                $msg['name'] = $val['name'];
                            }
                            if (isset($val['square_logo_url']) && $val['square_logo_url']) {
                                $msg['square_logo_url'] = $val['square_logo_url'];
                            }
                            if (isset($val['description']) && $val['description']) {
                                $msg['description'] = $val['description'];
                            } else {
                                $msg['description'] = '';
                            }
                            if (isset($val['groupid']) && $val['groupid']) {
                                $msg['groupid'] = $val['groupid'];
                            } else {
                                $msg['groupid'] = 0;
                            }
                            if (isset($val['is_close'])) {
                                $msg['is_close'] = $val['is_close'] ? 1 : 0;
                            }
                            if (isset($val['suiteid']) && $val['suiteid']) {
                                $msg['suiteid'] = $val['suiteid'];
                            }
                            if (isset($val['type'])) {
                                $msg['type'] = $val['type'];
                            }
                            if (isset($val['order'])) {
                                $msg['order'] = $val['order'];
                            }
                            if (!empty($agent_arr) && isset($val['agentid']) && $val['agentid'] && $agent_arr[$val['agentid']]) {
                                $msg['id'] = $agent_arr[$val['agentid']];
                                $msg['last_time'] = $now_time;
                                $save_data[] = $msg;
                            } else {
                                $msg['bind_time'] = $now_time;
                                $add_data[] = $msg;
                            }
                        }
                    } elseif (isset($val['type']) && 0==$val['type']) {
                        $buildApply[] = $val;
                        // 2 单独存储更新自建应用
                        if (2==$is_save) {
                            if (isset($val['agentid']) && $val['agentid']) {
                                $msg['agentid'] = $val['agentid'];
                            }
                            if (isset($val['name']) && $val['name']) {
                                $msg['name'] = $val['name'];
                            }
                            if (isset($val['square_logo_url']) && $val['square_logo_url']) {
                                $msg['square_logo_url'] = $val['square_logo_url'];
                            }
                            if (isset($val['description']) && $val['description']) {
                                $msg['description'] = $val['description'];
                            } else {
                                $msg['description'] = '';
                            }
                            if (isset($val['groupid']) && $val['groupid']) {
                                $msg['groupid'] = $val['groupid'];
                            } else {
                                $msg['groupid'] = 0;
                            }
                            if (isset($val['is_close'])) {
                                $msg['is_close'] = $val['is_close'] ? 1 : 0;
                            }
                            if (isset($val['suiteid']) && $val['suiteid']) {
                                $msg['suiteid'] = $val['suiteid'];
                            }
                            if (isset($val['type'])) {
                                $msg['type'] = $val['type'];
                            }
                            if (isset($val['order'])) {
                                $msg['order'] = $val['order'];
                            }
                            if (!empty($agent_arr) && isset($val['agentid']) && $val['agentid'] && $agent_arr[$val['agentid']]) {
                                $msg['id'] = $agent_arr[$val['agentid']];
                                $msg['last_time'] = $now_time;
                                $save_data[] = $msg;
                            } else {
                                $msg['bind_time'] = $now_time;
                                $add_data[] = $msg;
                            }
                        }
                    }
                    //  1 全部存储并实时变更
                    if (1==$is_save) {
                        if (isset($val['agentid']) && $val['agentid']) {
                            $msg['agentid'] = $val['agentid'];
                        }
                        if (isset($val['name']) && $val['name']) {
                            $msg['name'] = $val['name'];
                        }
                        if (isset($val['square_logo_url']) && $val['square_logo_url']) {
                            $msg['square_logo_url'] = $val['square_logo_url'];
                        }
                        if (isset($val['description']) && $val['description']) {
                            $msg['description'] = $val['description'];
                        } else {
                            $msg['description'] = '';
                        }
                        if (isset($val['groupid']) && $val['groupid']) {
                            $msg['groupid'] = $val['groupid'];
                        } else {
                            $msg['groupid'] = 0;
                        }
                        if (isset($val['is_close'])) {
                            $msg['is_close'] = $val['is_close'] ? 1 : 0;
                        }
                        if (isset($val['suiteid']) && $val['suiteid']) {
                            $msg['suiteid'] = $val['suiteid'];
                        }
                        if (isset($val['type'])) {
                            $msg['type'] = $val['type'];
                        }
                        if (isset($val['type'])) {
                            $msg['type'] = $val['type'];
                        }
                        if (isset($val['order'])) {
                            $msg['order'] = $val['order'];
                        }
                        if (!empty($agent_arr) && isset($val['agentid']) && $val['agentid'] && $agent_arr[$val['agentid']]) {
                            $msg['id'] = $agent_arr[$val['agentid']];
                            $msg['last_time'] = $now_time;
                            $save_data[] = $msg;
                        } else {
                            $msg['bind_time'] = $now_time;
                            $add_data[] = $msg;
                        }
                    }
                }
                $data = [
                    'systemApply' => $systemApply,
                    'threeApply' => $threeApply,
                    'buildApply' => $buildApply,
                ];
                if (!empty($add_data)) {
                    foreach ($add_data as $item1) {
                        $dbVillageQywxAgent->add($item1);
                    }
                };
                if (!empty($save_data)) {
                    foreach ($save_data as $item2) {
                        $dbVillageQywxAgent->dataUpdate($item2);
                    }
                }
                return $data;
            } else {
                fdump_api('请求应用获取失败>>>'.__LINE__,'qyweixin/getAgentListErrLog',1);
                fdump_api($property_id,'qyweixin/getAgentListErrLog',1);
                fdump_api($agent_list_url,'qyweixin/getAgentListErrLog',1);
                fdump_api($agent_list_data,'qyweixin/getAgentListErrLog',1);
                throw new \think\Exception($agent_list_data['errmsg']);
            }
        } else {
            throw new \think\Exception('获取失败');
        }
    }

    /**
     * Notes:条件获取企业应用信息
     * @param $where
     * @return array
     * @author: wanzy
     * @date_time: 2021/4/7 17:49
     */
    public function getAgentInfo($where) {
        $dbVillageQywxAgent = new VillageQywxAgent();
        $agentInfo = $dbVillageQywxAgent->getOne($where);
        if (!empty($agentInfo)) {
            $agentInfo = $agentInfo->toArray();
        } else {
            $agentInfo = [];
        }
        return $agentInfo;
    }

    /**
     * Notes: 获取当前物业绑定正常的应用
     * @param $property_id
     * @return array
     * @author: wanzy
     * @date_time: 2021/4/7 17:31
     */
    public function getAgentByProperty($property_id) {
        $dbVillageQywxAgent = new VillageQywxAgent();
        $where = [];
        $where[] = ['property_id','=',$property_id];
        $where[] = ['type', '=', 0];
        $where[] = ['agentid', '<>', ''];
        $where[] = ['secret', '<>', ''];
        $where[] = ['is_close', '=', 0];
        $agent_list = $dbVillageQywxAgent->getOne($where);
        if (!empty($agent_list)) {
            $agent_list = $agent_list->toArray();
        } else {
            $agent_list = [];
        }
        return $agent_list;
    }

    /**
     * Notes: 获取企业微信应用记录
     * @author: wanzy
     * @date_time: 2021/4/7 17:50
     */
    public function getAgentList($where,$type,$param_id) {
        $dbVillageQywxAgent = new VillageQywxAgent();
        $agent_list = $dbVillageQywxAgent->getSome($where,true,'property_id DESC,order DESC, agentid ASC');
        if (!empty($agent_list)) {
            $agent_list = $agent_list->toArray();
            foreach ($agent_list as &$item) {
                if (2==$type && $item['property_id'] == $param_id) {
                    $item['is_choose'] = true;
                } elseif (1==$type && $item['village_id'] == $param_id) {
                    $item['is_choose'] = true;
                } else {
                    $item['is_choose'] = false;
                }
                if (isset($item['secret']) && $item['secret']) {
                    $item['is_secret'] = true;
                    unset($item['secret']);
                } else {
                    $item['is_secret'] = false;
                }
            }
        } else {
            $agent_list = [];
        }
        return $agent_list;
    }

    /**
     * 获取企业微信信息
     * @param int $property_id
     * @param bool $field
     * @return array|bool|\think\Model|null
     */
    public function getEnterpriseWxBind($property_id=0,$field=true)
    {
        if(!$property_id)
            return false;
        $whereEnterpriseWxBind = [];
        $whereEnterpriseWxBind[] = ['bind_type','=',0];
        $whereEnterpriseWxBind[] = ['bind_id','=',$property_id];
        $data = $this->db_house_enterprise_wx_bind->getOne($whereEnterpriseWxBind,$field);
        return $data;
    }
}