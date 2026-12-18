<?php
/**
 * @author : liukezhu
 * @date : 2022/2/18
 */

namespace app\community\model\service;

use app\community\model\db\HouseVillage;
use app\community\model\db\HouseVillageUserBind;
use app\community\model\db\HouseWorker;
use app\community\model\db\PropertyGroup;
use think\facade\Db;
use app\community\model\db\HouseEnterpriseWxBind;
use app\community\model\db\HouseAdmin;
use app\community\model\db\PropertyAdmin;
class PropertyFrameworkService
{

    protected $PropertyGroup;
    protected $HouseWorkerService;
    protected $HouseVillage;
    protected $HouseWorker;
    protected $HouseVillageUserBind;
    protected $HouseEnterpriseWxBind;
    protected $HouseProgrammeService;
    protected $HouseVillageLabelService;

    public function __construct()
    {
        $this->PropertyGroup = new PropertyGroup();
        $this->HouseWorkerService=new HouseWorkerService();
        $this->HouseVillage=new HouseVillage();
        $this->HouseWorker =new HouseWorker();
        $this->HouseVillageUserBind = new HouseVillageUserBind();
        $this->HouseEnterpriseWxBind = new HouseEnterpriseWxBind();
        $this->HouseProgrammeService = new HouseProgrammeService();
        $this->HouseVillageLabelService = new HouseVillageLabelService();
    }

    //===================== 共用方法 ==============

    //todo 返回部门类型数据
    public function getDepartmentType(){
        $department_type=[];
        if(!empty($this->HouseWorkerService->worker_name)){
            foreach ($this->HouseWorkerService->worker_name as $k=>$v){
                $department_type[]=[
                    'key'=>$k,
                    'value'=>$v
                ];
            }
        }
        return $department_type;
    }

    //todo 校验组织数据
    public function checkOrganization($param){
        $village_info=[];
        if($param['village_id'] > 0){
            $village_info=$this->HouseVillage->getInfo(['village_id'=>$param['village_id']],'village_id,village_name');
        }
        if(in_array($param['group_type'],[1,2])){
            if(!isset($this->HouseWorkerService->worker_name[$param['department_type']])){
                throw new \think\Exception("请选择部门类型");
            }
            if(empty($param['name'])){
                throw new \think\Exception("部门名称不为空");
            }
            $data['name'] = trim($param['name']);
        }
        switch ($param['group_type']) {
            case 0: //小区
                if(empty($village_info)){
                    throw new \think\Exception("该小区不存在");
                }
                $now_village= $this->PropertyGroup->getOne([
                    ['property_id','=',$param['property_id']],
                    ['village_id','=',$param['village_id']],
                    ['is_del','=',0],
                    ['type','=',0]
                ],'village_id');
                if($now_village && !$now_village->isEmpty()){
                    throw new \think\Exception("该小区已被添加过，不可重复");
                }
                $data['name'] = $village_info['village_name'];
                $data['section_type'] = '';
                break;
            case 1: //小区部门
                $data['section_type'] = $this->HouseWorkerService->worker_name[$param['department_type']];
                $data['section_status'] = $param['department_type'];
                break;
            case 2: //物业部门
                $data['village_id'] = '';
                $data['section_type'] = $this->HouseWorkerService->worker_name[$param['department_type']];
                $data['section_status'] = $param['department_type'];
                break;
            default:
                throw new \think\Exception("类型不存在");
        }
        return $data;
    }

    //todo 递归组织
    public function recursionOrganization($fid){
        static $child = [];
        $list=$this->PropertyGroup->getColumn([['fid','=',$fid], ['is_del','=',0]],'id');
        if($list){
            foreach ($list as $v){
                if($v){
                    $child[] = $v;
                    $this->recursionOrganization($v);
                }
            }
        }
        return $child;
    }

    //todo 校验工作人员数据
    public function checkWorkParam($login_type,$param,$wid=0){
        if(empty($param['account'])){
            return api_output(1001,[],'请输入账号！');
        }
        if(empty($param['id_card'])){
            throw new \think\Exception('请输入身份证号!');
        }
        if(is_idcard($param['id_card']) == false){
            throw new \think\Exception('请填写正确的身份证号码!');
        }
        $property_group=$this->getPropertyGroup($param['property_id'],$param['department_id'],'village_id,type,section_status');
        $where[] = ['phone','=',$param['phone']];
        $where[] = ['is_del','=',0];
        if($wid > 0){
            $where[] = ['wid','<>',$wid];
        }
        if($login_type == 1){ //物业部门添加
            $where[] = ['property_id','=',$param['property_id']];
        }
        elseif($login_type == 2){ //小区部门添加
            $where[] = ['village_id','=',(empty($property_group['village_id']) ? $param['village_id'] : $property_group['village_id'])];
        }
        $house_worker=$this->HouseWorker->get_one($where,'village_id,phone');
        if($house_worker){
            throw new \think\Exception('该手机号【'.$param['phone'].'】已存在');
        }
        return $property_group;
    }

    //todo 统一组装返回提示用户信息
    public function getWorkName($user){
        if(isset($user['realname']) && !empty($user['realname'])){
            $str='姓名：'.$user['realname'];
        }elseif (isset($user['account']) && !empty($user['account'])){
            $str='账号名：'.$user['account'];
        }else{
            $str='手机号：'.$user['phone'];
        }
        return $str;
    }

    //todo 校验删除工作人员  $type 1:删除组织 2：删除工作人员
    public function checkWorkDel($param,$ids=[],$type){
        $is_del=false;
        if(in_array($param['login_role'],[4])){//物业 物业普通管理员
            $is_del=true;
        }elseif (in_array($param['login_role'],[5])){//小区 工作人员
            $is_del=true;
        }
        if($is_del){
            $wid=isset($param['user_admin']['wid']) ? intval($param['user_admin']['wid']) : 0;
            if($wid){
                if($type == 1){
                    $where[] = ['wid','=',$wid];
                    $where[] = ['is_del','=',0];
                    $info=$this->HouseWorker->get_one($where,'department_id');
                    if($info && !$info->isEmpty()){
                        if(!empty($param['group_id_all']) && in_array($info['department_id'],$param['group_id_all'])){
                            throw new \think\Exception('当前组织存在登录【'.(self::getWorkName($param['user_admin'])).'】，不可删除！');
                        }
                    }
                }else{
                    if(in_array($wid,$ids)){
                        throw new \think\Exception('当前登录【'.(self::getWorkName($param['user_admin'])).'】，不可删除！');
                    }
                }
            }
        }
    }

    //===================== db查询方法 ==============

    //todo 返回部门数据
    public function getPropertyGroup($property_id,$group_id,$field=true){
        $where[] = ['id','=',$group_id];
        $where[] = ['property_id','=',$property_id];
        $where[] = ['is_del','=',0];
        $rel=$this->PropertyGroup->getOne($where,$field);
        if (!$rel) {
            throw new \think\Exception("该组织架构不存在");
        }
        return $rel;
    }

    /**
     * 获取物业下未绑定分组小区
     * @author: liukezhu
     * @date : 2022/2/21
     * @param $property_id
     * @return mixed
     */
    public function dbPropertyUnboundVillage($property_id){
        $now_property= $this->PropertyGroup->getColumn([
            ['property_id','=',$property_id],
            ['is_del','=',0],
            ['type','=',0]
        ],'village_id');
        $where[]=['status','=',1];
        $where[]=['property_id','=',$property_id];
        if(!empty($now_property)){
            $where[] = ['village_id','not in',$now_property];
        }
        return $this->HouseVillage->getList($where,'village_id,village_name');
    }

    public function getOnePropertyGroup($whereArr,$field=true){
        $rel=$this->PropertyGroup->getOne($whereArr,$field);
        if ($rel && !$rel->isEmpty()) {
            $rel=$rel->toArray();
        }else{
            $rel=array();
        }
        return $rel;
    }
    public function addOnePropertyGroup($dataArr){
        $rel= $this->PropertyGroup->addFind($dataArr);
        return $rel;
    }
    //===================== 业务方法 ==============

    //todo 获取物业、小区组织架构
    public function businessNav($login_type,$property_id,$village_id,$menus=[],$where=array()){
        $where[] = ['is_del','=',0];
        $where[] = ['property_id','=',$property_id];
        $dataList=$this->PropertyGroup->getList($where,'id,fid,name,type,village_id',0,10,'sort desc,id desc');
        if($dataList && !$dataList->isEmpty()){
            $dataList= $dataList->toArray();
        }
        if($login_type == 2 && $dataList){
            $lists01=$lists02=[];
            foreach ($dataList as $v){
                if($v['type'] == 0 && $v['village_id'] == $village_id){
                    $lists01[]=$v;
                }else{
                    $lists02[]=$v;
                }
            }
            if($lists01){
                $dataList=array_merge($lists01,$lists02);
            }
        }
        $new_organization = [];
        $type=[0=>0, 1=>1, 2=>2, 99=>3];
        $menus_edit=$menus_del=1;
        if($login_type == 2 && !empty($menus)){
            if(!in_array(295,$menus)){ //编辑组织架构
                $menus_edit=0;
            }
            if(!in_array(296,$menus)){ //编辑组织架构
                $menus_del=0;
            }
        }
        foreach ($dataList as $key=>$val){
            $is_edit=$is_del=0;
            if(($val['type'] == 1 || $val['type'] == 2) && $login_type == 1){// 物业判断
                $is_edit=$is_del=1;
            }elseif ($val['village_id'] == $village_id && $login_type == 2 && $val['type'] != 0){
                $is_edit=$menus_edit;
                $is_del=$menus_del;
            }
            $new_organization[$key] = [
                'id'=>$val['id'],
                'fid'=>$val['fid'],
                'title'=> $val['name'],
                'key'=> '1-'.$val['village_id'].'-'.$val['name'].'-'.$val['id'],
                'scopedSlots'=> ['title'=> "edit_out"],
                'is_edit'=>$is_edit,
                'is_del'=>$is_del,
                'type'=>$type[$val['type']],//  0是小区 1 小区部门 2物业部门 3 物业
            ];
        }
        $new_arr = (new OrganizationStreetService())->getTree($new_organization);
        $key = [];
        if(isset($new_arr[0]['key'])){
            $key=[
                ['key'=>$new_arr[0]['key'], 'assets_id'=> 1],
            ];
        }
        $button['icon']=cfg('site_url').'/tpl/House/default/static/images/qyWeixin/qyweixinIcon1.png';
        if($login_type == 1){
            $button['status']=1;
        }else{
            $button['status']=0;
        }
        $data['button']=$button;
        $data['menu_list'] = $new_arr;
        $data['key'] = $key;
        return $data;

    }

    //todo 获取组织架构下面的人员或账号
    public function businessTissueUser($param){
        $property_group=$this->getPropertyGroup($param['property_id'],$param['group_id'],'type,village_id');
        $button=[
            'is_org'=>true,
            'is_user'=>true,
            'is_del'=>true,
            'data_see'=>true,
            'data_edit'=>true,
            'data_del'=>true,
        ];
        if($param['role_type'] == 2){ //小区判断
           if($property_group['village_id'] != $param['village_id']){
               $button=[
                   'is_org'=>false,
                   'is_user'=>false,
                   'is_del'=>false,
                   'data_see'=>true,
                   'data_edit'=>false,
                   'data_del'=>false,
               ];
           }
            if(!empty($param['menus'])){
                if(!in_array(292,$param['menus'])){ //添加子组织
                    $button['is_org']=false;
                }
                if(!in_array(293,$param['menus'])){ //添加人员
                    $button['is_user']=false;
                }
                if(!in_array(294,$param['menus'])){ //查看人员
                    $button['data_see']=false;
                }
                if(!in_array(297,$param['menus'])){ //编辑子组织
                    $button['data_edit']=false;
                }
                if(!in_array(296,$param['menus'])){ //删除人员
                    $button['is_del']=false;
                    $button['data_del']=false;
                }
            }
        }
        $where[]=['w.is_del','=',0];
        $where[]=['w.status','<>',4];
        $where[]=['w.property_id','=',$param['property_id']];
        if(!empty($param['keywords'])){
            $where[] = ['w.name|w.phone|w.job_number', 'like', '%' . $param['keywords'] . '%'];
        }
        else{
            $where[]=['w.department_id','=',$param['group_id']];
        }
        $order='w.wid desc';
        $field='w.wid,w.job_number,w.name,w.phone,w.gender,w.open_door,w.openid,w.nickname,w.avatar,g.name as group_name,w.group_id,w.village_id,w.xtype,w.relation_id';
        $res=$this->HouseWorkerService->getWorkerList($where,$field,$order,$param['page'],10);
        if(!empty($res['list'])){
            $houseAdminDb = new HouseAdmin();
            foreach ($res['list'] as &$v){
                $label='';
                $xtype=[];
                if(!empty($v['village_id'])){
                    $label= $this->HouseProgrammeService->getProgrammeWid($v['village_id'],$v['wid'],$v['group_id'],1,3);
                }
                if($property_group['village_id']){
                    if($v['xtype'] == 2 && $v['relation_id']>0){
                        $xtype=[
                            ['value'=>'工','color'=>'red','title'=>'工作人员账号登录'],
                        ];
                        $whereArr=array(['village_id','=',$v['village_id']]);
                        $whereArr[]=['wid','=',$v['wid']];
                        $whereArr[]=['id','=',$v['relation_id']];
                        $houseAdmin = $houseAdminDb->getOne($whereArr);
                        if($houseAdmin && !$houseAdmin->isEmpty()){
                            $houseAdmin=$houseAdmin->toArray();
                            if($houseAdmin['status']==1){
                                $xtype[]= ['value'=>'管','color'=>'#1890FF','title'=>'小区管理员账号登录'];
                            }
                        }

                    }else{
                        $xtype=[
                            ['value'=>'工','color'=>'red','title'=>'工作人员账号登录'],
                        ];
                    }
                }
                $v['label']=$label;
                $v['name_type']=$xtype;
            }
            unset($v);
        }
        return array_merge($res,['button'=>$button]);
    }

    //todo 获取类型参数
    public function businessGroupParam($login_type,$property_id,$group_id,$type=0){
        $property_group=$this->getPropertyGroup($property_id,$group_id,'type,village_id');
        $data=[
            'department_type'=>self::getDepartmentType(),
        ];
        $group_type=[];
        if($type == 0){
            if((intval($property_group['village_id']) > 0) || $login_type == 2){
                $group_type=[
                    ['key'=>1, 'value'=>'小区部门']
                ];
                $data['is_show']=true;
                $data['key']=1;
            }
            else{
                $group_type=[
                    ['key'=>2, 'value'=>'物业部门'],
                    ['key'=>0, 'value'=>'小区'],
                ];
                $data['is_show']=false;
            }
        }
        else{
            if($property_group['type'] == 0){
                $group_type[]=['key'=>0, 'value'=>'小区'];
            }
            elseif ($property_group['type'] == 1){
                $group_type[]=['key'=>1, 'value'=>'小区部门'];
            }
            elseif ($property_group['type'] == 2){
                $group_type[]=['key'=>2, 'value'=>'物业部门'];
            }
            $data['key']=$property_group['type'];
            $data['is_show']=true;
        }
        $data['group_type']=$group_type;
        return $data;
    }

    //todo 添加子组织
    public function businessOrganizationAdd($param){
        $data=[
            'fid'=>$param['fid'],
            'sort'=>$param['sort'],
            'status'=>1,
            'type'=>$param['group_type'],
            'property_id'=>$param['property_id'],
            'village_id'=>$param['village_id']
        ];
        $data=array_merge($data,$this->checkOrganization($param));
        $rel= $this->PropertyGroup->addFind($data);
        if($rel){
            return ['error'=>true,'msg'=>'添加成功'];
        }else{
            return ['error'=>false,'msg'=>'添加失败'];
        }
    }

    //todo 返回子组织数据
    public function businessOrganizationQuery($param){
        $property_group=$this->getPropertyGroup($param['property_id'],$param['id']);
        $group_type=[];
        if($property_group['type'] == 0){
            $group_type[]=['key'=>0, 'value'=>'小区'];
        }
        elseif ($property_group['type'] == 1){
            $group_type[]=['key'=>1, 'value'=>'小区部门'];
        }
        elseif ($property_group['type'] == 2){
            $group_type[]=['key'=>2, 'value'=>'物业部门'];
        }
        $data=[
            'data'=>[
                'id'=>$property_group['id'],
                'fid'=>$property_group['fid'],
                'name'=>$property_group['name'],
                'group_type'=>$property_group['type'],
                'department_type'=>$property_group['section_status'],
                'sort'=>$property_group['sort'],
            ],
        ];
        return $data;
    }

    //todo 子组织数据
    public function businessOrganizationSub($param){
        $property_group=$this->getPropertyGroup($param['property_id'],$param['id']);
        $data=[
            'sort'=>$param['sort'],
        ];
        $data1=array_merge($data,$this->checkOrganization($param));
        $this->PropertyGroup->editFind([['property_id','=',$param['property_id']],['id','=',$property_group['id']]],$data1);
        if($property_group && isset($data1['section_status']) && !empty($data1['section_status'])){
            $this->HouseWorker->editData([
                ['property_id','=',$property_group['property_id']],
                ['village_id','=',$property_group['village_id']],
                ['department_id','=',$property_group['id']]
            ],['type'=>$data1['section_status']]);
        }
        return ['error'=>true,'msg'=>'编辑成功'];
    }

    //todo 删除子组织
    public function businessOrganizationDel($param){
        $group_id=$this->recursionOrganization($param['id']);
        if($group_id){
            $group_id=array_merge([$param['id']],$group_id);
        }else{
            $group_id=[$param['id']];
        }
        if(empty($group_id)){
            throw new \think\Exception('数据为空，请刷新数据');
        }
        Db::startTrans();
        try {
            //删除上下级组织
            $this->checkWorkDel([
                'property_id'  => $param['property_id'],
                'login_role'   => $param['login_role'],
                'role_type'    => $param['role_type'],
                'user_admin'   => $param['user_admin'],
                'group_id_all' => $group_id
            ],[],1);
            $this->PropertyGroup->editFind([['property_id','=',$param['property_id']],['id','in',$group_id]],['is_del'=>1]);
            $where[] = ['department_id','in',$group_id];
            $where[] = ['property_id','=',$param['property_id']];
            $where[] = ['is_del','=',0];
            $this->businessWorkerDel($param['property_id'],$where);
            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            throw new \think\Exception($e->getMessage());
        }
        return ['error'=>true,'msg'=>'删除成功'];
    }

    //todo 返回工作人员数据
    public function businessWorkerQuery($param){
        $where[] = ['wid','=',$param['wid']];
//        $where[] = ['department_id','=',$param['group_id']];
        $where[] = ['is_del','=',0];
        $where[] = ['property_id','=',$param['property_id']];
        $info=$this->HouseWorker->get_one($where);
        if(!$info || $info->isEmpty()){
            throw new \think\Exception('该数据不存在');
        }
        $info=$info->toArray();
        $is_true=false;
        if(in_array($param['login_role'],[3,6,8])){
            $is_true=true;
        }
        $wx_bind_id=$this->HouseEnterpriseWxBind->getOne(['bind_id'=>$param['property_id']],'pigcms_id');
        $qy_txt = '未同步';
        $qy_time = '暂无';
        $is_worker_admin=0;
        $houseAdminDb = new HouseAdmin();
        if($info['xtype']==2 && $info['relation_id']>0){
            $whereArr=array(['village_id','=',$info['village_id']]);
            $whereArr[]=['wid','=',$param['wid']];
            $whereArr[]=['id','=',$info['relation_id']];
            $houseAdmin = $houseAdminDb->getOne($whereArr);
            if($houseAdmin && !$houseAdmin->isEmpty()){
                $houseAdmin=$houseAdmin->toArray();
                if($houseAdmin['status']==1){
                    $is_worker_admin=1;
                }
            }
        }
        if($wx_bind_id){
            if ($info['update_time']) {
                $qy_time = date('Y-m-d H:i:s', $info['update_time']);
            } elseif($info['qy_time']) {
                $qy_time = date('Y-m-d H:i:s', $info['qy_time']);
            } elseif ($info['del_time']) {
                $qy_time = date('Y-m-d H:i:s', $info['del_time']);
            }
            if (!in_array($info['qy_status'],[1,4]) && trim($info['qy_reasons'])) {
                $qy_txt = '【同步失败】';
            } elseif (1==$info['qy_status']) {
                if (trim($info['qy_reasons'])) {
                    $qy_txt = '【同步成功】';
                } else {
                    $qy_txt = '【同步成功】';
                }
            } elseif (4==$info['qy_status']) {
                if (trim($info['qy_reasons'])) {
                    $qy_txt = '【同步删除】';
                } else {
                    $qy_txt = '【同步删除】';
                }
                if ($info['del_time']) {
                    $qy_time = date('Y-m-d H:i:s', $info['del_time']);
                }
            }
        }
        $data=[];
        $info['job_create_time']=!empty($info['job_create_time']) ? date('Y-m-d',$info['job_create_time']) : '';
        if($param['source_type'] == 1){
            if (cfg('householdIdShow')==1) {
                if(isset($info['village_id']) && isset($info['phone']) && $info['phone'] && $info['village_id']){
                    $whereBind = [];
                    $whereBind[] = ['phone','=',$info['phone']];// 原手机号
                    $whereBind[] = ['village_id','=',$info['village_id']];
                    $whereBind[] = ['type','=',4];
                    $whereBind[] = ['status','<>',4];
                    $bind_user=$this->HouseVillageUserBind->getOne($whereBind,'pigcms_id');
                    if ($bind_user && isset($bind_user['pigcms_id'])) {
                        $data[]= ['name'=>'ID','value'=>$bind_user['pigcms_id'],'type'=>0];
                    }
                }
            }
            $data[]= ['name'=>'编号','value'=>$info['job_number'],'type'=>0];
            $data[]= ['name'=>'姓名','value'=>$info['name'],'type'=>0];
            $data[]= ['name'=>'性别','value'=>($info['gender'] == 1 ? '男' : '女'),'type'=>0];
            $data[]= ['name'=>'手机号码','value'=>$info['phone'],'type'=>0];
            if($is_true){
                $data[]= ['name'=>'身份证号','value'=>$info['id_card'],'type'=>0];
                $data[]= ['name'=>'IC卡','value'=>$info['ic_card'],'type'=>0];
            }
            $data[]= ['name'=>'微信号','value'=>$info['weixin_num'],'type'=>0];
            if($is_true){
                $data[]= ['name'=>'入职时间','value'=>$info['job_create_time'],'type'=>0];
            }
            $data[]= ['name'=>'是否可以开门','value'=>($info['open_door'] == 1 ? '是' :'否'),'type'=>0];
            $data[]= ['name'=>'备注','value'=>$info['note'],'type'=>0];
            $data[]= ['name'=>'企业微信同步状态','value'=>$qy_txt,'type'=>0];
            $data[]= ['name'=>'企业微信同步时间','value'=>$qy_time,'type'=>0];
            $label='';
            if(!empty($info['village_id'])){
                $label= $this->HouseProgrammeService->getProgrammeWid($info['village_id'],$param['wid'],$info['group_id']);
            }
            $data[]= ['name'=>'标签','value'=>$label,'type'=>1];
            if($is_worker_admin>0){
                $data[]= ['name'=>'小区管理人员身份','value'=>'是','type'=>0];
            }else{
                $data[]= ['name'=>'小区管理人员身份','value'=>'否','type'=>0];
            }

        }
        else{
            $upload_face=[
                'status'=>0,
                'url'=>''
            ];
            if($param['login_type'] == 2 && $param['village_id'] == $info['village_id']){
                $where=[];
                $where[] = ['phone','=',$info['phone']];// 原手机号
                $where[] = ['village_id','=',$info['village_id']];
                $where[] = ['type','=',4];
                $where[] = ['status','<>',4];
                $bind_user=$this->HouseVillageUserBind->getOne($where);
                if($bind_user && !$bind_user->isEmpty()){
                    $upload_face=[
                        'status'=>1,
                        'url'=>cfg('site_url').'/shequ.php?g=House&c=User&a=faces&id='.$bind_user['pigcms_id']
                    ];
                }
            }
            $data=[
                'wid'=>$info['wid'],
                'job_number'=>$info['job_number'],
                'work_name'=>$info['name'],
                'gender'=>$info['gender'],
                'phone'=>$info['phone'],
                'id_card'=>$info['id_card'],
                'ic_card'=>$info['ic_card'],
                'job_create_time'=>$info['job_create_time'],
                'open_door'=>$info['open_door'],
                'remarks'=>$info['note'],
                'account'=>$info['account'],
                'qy_txt'=>$qy_txt,
                'qy_time'=>$qy_time,
                'upload_face'=>$upload_face,
                'is_worker_admin'=>$is_worker_admin,
            ];
        }
        return $data;
    }

    //工作人员对应的用户更新
    protected function worker_user_amend($wid,$phone){
        $time=time();
        $worker=$this->HouseWorker->get_one(['wid'=>$wid]);
        if(!$worker || $worker->isEmpty()){
            fdump_api(['工作人员数据不存在=='.__LINE__,$wid],'framework/worker_user_amend',1);
           return false;
        }
        if(empty($worker['village_id'])){
            fdump_api(['工作人员village_id为空=='.__LINE__,$wid],'framework/worker_user_amend',1);
            return false;
        }
        $data['village_id'] = $worker['village_id'];
        $data['type'] = 4 ;//工作人员
        $data['memo'] ='工作人员自动绑定小区';
        $data['status'] = 1 ;
        $data['pass_time'] = $time;
        $data['phone']=$worker['phone'];
        $data['name']=$worker['name'];
        $where[] = ['phone','=',$phone];// 原手机号
        $where[] = ['village_id','=',$worker['village_id']];
        $where[] = ['type','=',4];
        $where[] = ['status','in',[1,2]];
        $bind_info=$this->HouseVillageUserBind->getOne($where);
        if($bind_info && !$bind_info->isEmpty()){
            $bind_info=$bind_info->toArray();
        }
        //查询输入的手机号变更uid
        $now_user=invoke_cms_model('User/get_user', [
            'field_value'=>$worker['phone'],
            'field'=>'phone',
        ]);
        if($worker['phone'] != $phone){
            $this->HouseVillageUserBind->saveOne([
                ['phone','=',$phone],
                ['village_id','=',$worker['village_id']],
                ['type','=',4],
                ['status','in',[1,2]]
            ],['status'=>0]);
        }
        $data['uid'] = isset($now_user['retval']['uid']) ? $now_user['retval']['uid'] : 0;
        if ($bind_info) { // 已有业主信息 更新
            $set =$this->HouseVillageUserBind->saveOne($where,$data);
            if (!$set) {
                fdump_api(['物业编辑工作人员错误11=='.__LINE__,$set,$where,$data],'framework/worker_user_amend',1);
            }
            $pigcms_id = $bind_info['pigcms_id'];
            if(!isset($data['uid'])){
                $data['uid']=$bind_info['uid'];
            }
        }else{
            $data['usernum'] = rand(0,99999) . '-' . time();
            $data['add_time'] = $time ;
            $data['housesize']='';
            $data['water_price']='';
            $data['electric_price']='';
            $data['gas_price']='';
            $data['park_price']='';
            $data['property_price']='';
            $data['address']='';
            $data['property_starttime']='';
            $data['card_no']='';
            $data['door_control']='';
            $data['reason']='';
            $data['attribute']='';
            $data['v_id']='';
            $data['u_id']='';
            $data['door_code']='';
            $data['door_name']='';
            $data['keyId']='';
            $data['add_face_time']='';
            $data['face_img_status']='';
            $data['face_img_reason']='';
            $data['a2_face_door_keyId']='';
            $data['is_all_notice']='';
            $data['id_card']='';
            $data['ic_card']='';
            $data['nmv_card']='';
            $pigcms_id=$this->HouseVillageUserBind->addOne($data);
            if (!$pigcms_id) {
                fdump_api(['物业添加工作人员错误22=='.__LINE__,$pigcms_id,$where,$data],'framework/worker_user_amend',1);
            }
        }
        if ($pigcms_id>0 && isset($data['uid'])) {
            invoke_cms_model('House_face_img/house_user_face_device_info', [
                'uid'=>$data['uid'],
                'pigcms_id'=>$pigcms_id,
            ]);
        }
    }

    //todo 添加工作人员
    public function businessWorkerAdd($login_type,$param){
        //$login_type 1是物业 2是小区 3街道
        $property_group=$this->checkWorkParam($login_type,$param);
        if($property_group['section_status']!==0 && $property_group['section_status'] == null ){
            $param['type'] = '-1';
        }else{
            $param['type'] = intval($property_group['section_status'])>=0 ? intval($property_group['section_status']) : '-1';
        }
        if(!empty($param['password'])){
            $param['password']=md5($param['password']);
        }
        $param['status']=1;
        $param['people_type']=$property_group['type'];
        $xtype='';
        if($login_type==1){
            $xtype='property';
            if(!empty($property_group['village_id'])){
                $param['village_id']=$property_group['village_id'];
            }
        }elseif($login_type==2){
            $xtype='village';
        }
        if(!empty($xtype)){
            $tmpRet=$this->saveWorkerData($param,$xtype);
            if(!$tmpRet['error']){
                return $tmpRet;
            }else{
                $rel=$tmpRet['wid'];
                $this->worker_user_amend($rel,$param['phone']);
                return $tmpRet;
            }
        }else{
            $rel=$this->HouseWorker->addFind($param);
            if($rel){
                $this->worker_user_amend($rel,$param['phone']);
                return ['error'=>true,'msg'=>'添加成功'];
            }else{
                return ['error'=>false,'msg'=>'添加失败'];
            }
        }
    }

    //todo 编辑工作人员
    public function businessWorkerSub($login_type,$wid,$param){
        $house_worker=$this->HouseWorker->get_one(['wid'=>$wid],'village_id,phone');
        $this->checkWorkParam($login_type,$param,$wid);
        $where=[];
        $where[] = ['is_del','=',0];
        $where[] = ['wid','=',$wid];
        if(empty($param['account'])){
            unset($param['account']);
        }
        if(empty($param['password'])){
            unset($param['password']);
        }else{
            $param['password']=md5($param['password']);
        }
        unset($param['department_id']);
        $xtype='';
        if($login_type==1){
            $xtype='property';
        }elseif($login_type==2){
            $xtype='village';
        }
        if(!empty($xtype)){
            $tmpRet=$this->saveWorkerData($param,$xtype,$wid);
            if(!$tmpRet['error']){
                return $tmpRet;
            }else{
                $this->worker_user_amend($wid,$house_worker['phone']);
                return $tmpRet;
            }
        }else{
            unset($param['property_id'],$param['village_id'],$param['department_id']);
            $this->HouseWorker->editData($where,$param);
            $this->worker_user_amend($wid,$house_worker['phone']);
            return ['error'=>true,'msg'=>'编辑成功'];
        }
    }

    //todo 删除工作人员
    public function businessWorkerDel($property_id,$where,$type=0){
        $house_worker_list=$this->HouseWorker->getAll($where,'wid,village_id,property_id,phone,xtype,relation_id');
        if($house_worker_list && !$house_worker_list->isEmpty()){
            $house_worker_list=$house_worker_list->toArray();
            //删除工作人员
            $this->HouseWorker->editData($where,['is_del'=>1,'status'=>4]);
            $houseAdminDb = new HouseAdmin();
            $propertyAdminDb = new PropertyAdmin();
            foreach ($house_worker_list as $v){
                if($v['xtype']==1 && $v['relation_id']>0){
                    //物业关联账号
                    $whereTmp=array('id'=>$v['relation_id'],'property_id'=>$v['property_id']);
                    $propertyAdminDb->delPropertyAdmin($whereTmp);
                }elseif ($v['xtype']==2 && $v['relation_id']>0){
                    //小区关联账号
                    $whereTmp=array('id'=>$v['relation_id'],'village_id'=>$v['village_id']);
                    $houseAdminDb->delHouseAdmin($whereTmp);
                    //同步删除权限方案工作人员标签
                    $this->HouseProgrammeService->programmeRelationDel([
                        ['village_id','=',$v['village_id']],
                        ['wid','=',$v['wid']]
                    ]);
                }
                if($v['phone'] && !empty($v['village_id'])){
                    $bind_user=$this->HouseVillageUserBind->getOne([
                        ['phone','=',$v['phone']],
                        ['village_id','=',$v['village_id']],
                        ['type','=',4],
                    ]);
                    if($bind_user && !$bind_user->isEmpty()){
                        $bind_user=$bind_user->toArray();
                        $this->HouseVillageUserBind->saveOne(['pigcms_id'=>$bind_user['pigcms_id']],['status'=>4]);
                        //todo 同步删除设备数据
                        invoke_cms_model('House_village_face_door/del_work_user_bind', [
                            'pigcms_id'=>$bind_user['pigcms_id'],
                            'village_id'=>$v['village_id'],
                            'bind_user'=>$bind_user
                        ]);
                    }
                }
            }
            $num=count($house_worker_list);
            if($property_id){
                // 删除完成考虑到可能删除数据过多 直接同步整体同步一次
                invoke_cms_model('Property_group/sync_to_enterprise_wechat', ['property_id'=>$property_id]);
            }
            return ['error'=>true,'msg'=>'删除成功，已处理【'.$num.'】条数据'];
        }else{
            if($type == 1){
                throw new \think\Exception('选中的数据不存在');
            }
            return ['error'=>false,'msg'=>'选中的数据不存在'];
        }
    }

    //todo 同步信息至企业微信
    public function businessSynQw($property_id){
        $wx_bind_id=$this->HouseEnterpriseWxBind->getOne(['bind_id'=>$property_id],'access_token, expires_in, corpid, permanent_code');
        if (!$wx_bind_id['corpid'] || !$wx_bind_id['permanent_code']) {
            throw new \think\Exception('请先进行企业微信授权');
        }
        $rr=invoke_cms_model('Property_group/sync_to_enterprise_wechat', ['property_id'=>$property_id]);
        if($rr['retval']){
            return ['error'=>true,'msg'=>'已经同步'];
        }else{
            return ['error'=>false,'msg'=>'同步失败'];
        }
    }

    //保存和更新工作人员数据
    public function saveWorkerData($datas=array(),$xtype='',$wid=0){
        if(empty($datas) || empty($xtype)){
            return ['error'=>false,'msg'=>'保存数据不能为空！'];
        }
        if(isset($datas['account'])){
            $datas['account']=trim($datas['account']);
        }
        $datas['remarks']=isset($datas['note']) ? $datas['note'] : '';
        $village_id=0;
        if(isset($datas['village_id'])){
            $village_id=$datas['village_id'];
            unset($datas['village_id']);
        }
        $property_id=0;
        if(isset($datas['property_id'])){
            $property_id=$datas['property_id'];
            unset($datas['property_id']);
        }
        if($xtype=='village' && $village_id<=0){
            return ['error'=>false,'msg'=>'小区id数据错误！'];
        }
        if($xtype=='property' && $property_id<=0){
            return ['error'=>false,'msg'=>'物业id数据错误！'];
        }
        $is_worker_admin=0;
        if(isset($datas['is_worker_admin'])){
            $is_worker_admin=$datas['is_worker_admin'];
            unset($datas['is_worker_admin']);
        }
        $whereWork=array();
        $whereWork[]=array('account','=',$datas['account']);
        $whereWork[]=array('is_del','=',0);
        $whereWork[]=array('status','<>',4);
        if($xtype=='village'){
            $whereWork[]=array('xtype','=',2);
        }else if($xtype=='property'){
            $whereWork[]=array('xtype','=',1);
        }
        if($wid>0){
            $whereWork[]=array('wid','<>',$wid);
        }
        $worker=$this->HouseWorker->get_one($whereWork);
        if ($worker && !$worker->isEmpty()) {
            return ['error'=>false,'msg'=>'您添加的【'.$datas['account'].'】账号已存在！'];
        }
        if($wid>0){
            $whereArr=array('wid'=>$wid);
            $worker=$this->HouseWorker->get_one($whereArr);
            if (!$worker || $worker->isEmpty()) {
                return ['error'=>false,'msg'=>'未找到要修改的数据！'];
            }else{
                $worker=$worker->toArray();
            }
            //更新
            $ret=$this->HouseWorker->editData($whereArr,$datas);
            $worker=$this->HouseWorker->get_one($whereArr);
            $worker=$worker->toArray();
            $worker=array_merge($worker,$datas);
            if($worker['xtype']==1 && ($worker['relation_id']>0)){
                //物业
                $relation_id=$worker['relation_id'];
                $property_admin_arr=array();
                $property_admin_arr['account']=$worker['account'];
                $property_admin_arr['pwd']=$worker['password'];
                $property_admin_arr['realname']=$worker['name'];
                $property_admin_arr['phone']=$worker['phone'];
                $property_admin_arr['wid']=$wid;
                if(isset($datas['menus'])){
                    $property_admin_arr['menus']=$worker['menus'];
                }
                $property_admin_arr['remarks']=$worker['remarks'];

                $propertyAdminDb = new PropertyAdmin();
                if($relation_id>0){
                    $houseAdminWhere=array('id'=>$relation_id);
                    $upres = $propertyAdminDb->save_one($houseAdminWhere,$property_admin_arr);
                }
                return ['error'=>true,'msg'=>'修改成功！','wid'=>$wid];
            }
            elseif($worker['xtype']==2){
                //小区
                $relation_id=$worker['relation_id'];
                $house_admin_arr=array();
                $house_admin_arr['account']=$worker['account'];
                $house_admin_arr['pwd']=$worker['password'];
                $house_admin_arr['realname']=$worker['name'];
                $house_admin_arr['phone']=$worker['phone'];
                if(isset($datas['menus'])){
                    $house_admin_arr['menus']=$worker['menus'];
                }
                if(isset($datas['group_id'])){
                    $house_admin_arr['group_id']=$worker['group_id'];
                }
                $house_admin_arr['remarks']=$worker['remarks'];
                $house_admin_arr['wid']=$wid;
                if($is_worker_admin<1){
                    $house_admin_arr['status']=2;
                }else{
                    $house_admin_arr['status']=1;
                }
                $houseAdminDb = new HouseAdmin();

                if($relation_id<1){
                    $houseAdmin = $houseAdminDb->getOne(array('wid'=>$wid));
                    if($houseAdmin && !$houseAdmin->isEmpty()){
                        $houseAdmin=$houseAdmin->toArray();
                        $relation_id=$houseAdmin['id'];
                        $this->HouseWorker->editData(array('wid'=>$wid),array('xtype'=>2,'relation_id'=>$relation_id));
                    }
                }
                if($relation_id>0){
                    $houseAdminWhere=array('id'=>$relation_id);
                    $upres = $houseAdminDb->save_one($houseAdminWhere,$house_admin_arr);
                }
            }else if($worker['xtype']==0 && $worker['relation_id']==0 && $xtype=='village' && $worker['village_id']>0){
                $houseAdminDb = new HouseAdmin();
                $whereArr=array(['village_id','=',$worker['village_id']]);
                $whereArr[]=['wid','=',$wid];
                $houseAdmin = $houseAdminDb->getOne($whereArr);
                if((!$houseAdmin || $houseAdmin->isEmpty()) && !empty($worker['account'])){
                    $whereArr=array(['account','=',$worker['account']],['village_id','=',$worker['village_id']],['status','=',1]);
                    $whereArr[]=['wid','<',1];
                    $houseAdmin = $houseAdminDb->getOne($whereArr);
                    if((!$houseAdmin || $houseAdmin->isEmpty()) && !empty($worker['phone'])){
                        $whereArr=array(['phone','=',$worker['phone']],['village_id','=',$worker['village_id']],['status','=',1]);
                        $whereArr[]=['wid','<',1];
                        $houseAdmin = $houseAdminDb->getOne($whereArr);
                    }
                }
                if($houseAdmin && !$houseAdmin->isEmpty()){
                    $houseAdmin=$houseAdmin->toArray();
                    $relation_id=$houseAdmin['id'];
                    $this->HouseWorker->editData(array('wid'=>$wid),array('xtype'=>2,'relation_id'=>$relation_id));

                    $house_admin_arr=array();
                    $house_admin_arr['account']=$worker['account'];
                    $house_admin_arr['pwd']=$worker['password'];
                    $house_admin_arr['realname']=$worker['name'];
                    $house_admin_arr['phone']=$worker['phone'];
                    $house_admin_arr['menus']=!empty($worker['menus']) ? $worker['menus']:'';
                    $house_admin_arr['group_id']=$worker['group_id'];
                    $house_admin_arr['remarks']=$worker['remarks'];
                    $house_admin_arr['wid']=$wid;
                    if($is_worker_admin<1){
                        $house_admin_arr['status']=2;
                    }else{
                        $house_admin_arr['status']=1;
                    }
                    $houseAdminWhere=array('id'=>$relation_id);
                    $upres = $houseAdminDb->save_one($houseAdminWhere,$house_admin_arr);
                }else{
                    $house_admin_arr=array();
                    $house_admin_arr['village_id']=$worker['village_id'];
                    $house_admin_arr['account']=$worker['account'];
                    $house_admin_arr['pwd']=$worker['password'];
                    $house_admin_arr['realname']=$worker['name'];
                    $house_admin_arr['phone']=$worker['phone'];
                    $house_admin_arr['menus']=!empty($worker['menus']) ? $worker['menus']:'';
                    $house_admin_arr['group_id']=$worker['group_id'];
                    $house_admin_arr['remarks']=$worker['remarks'];
                    $house_admin_arr['wid']=$wid;
                    $house_admin_arr['time']=time();
                    if($is_worker_admin<1){
                        $house_admin_arr['status']=2;
                    }else{
                        $house_admin_arr['status']=1;
                    }
                    $relation_id = $houseAdminDb->addData($house_admin_arr);
                    if($relation_id>0){
                        $this->HouseWorker->editData(array('wid'=>$wid),array('xtype'=>2,'relation_id'=>$relation_id));
                    }
                }
            }
            return ['error'=>true,'msg'=>'修改成功！','wid'=>$wid];
        }
        else{
            //添加
            $datas['village_id']=$village_id;
            $datas['property_id']=$property_id;
            $datas['openid']='';
            $datas['nickname']='';
            $datas['avatar']='';
            $datas['create_time']=time();
            $datas['reply_count']='';
            $datas['score_all']='';
            $datas['score_mean']='';
            $datas['num']='';
            $datas['login_time']=0;
            if($xtype=='village'){
                $datas['xtype']=2;
            }else if($xtype=='property'){
                $datas['xtype']=1;
            }
            if($xtype=='property'){
                //物业
                $propertyAdminDb = new PropertyAdmin();
                $propertyWhere=array('account'=>$datas['account'],'status'=>1);
                $propertyArr=$propertyAdminDb->get_one($propertyWhere);
                if ($propertyArr && !$propertyArr->isEmpty()) {
                    return ['error'=>false,'msg'=>'该人员【'.$datas['account'].'】账号已存在！请换个账号。'];
                }
                $wid=$this->HouseWorker->addData($datas);
                if(empty($wid) || $wid<1){
                    return ['error'=>false,'msg'=>'组织架构数据保存失败了！'];
                }
                $property_admin_arr=array();
                $property_admin_arr['property_id']=$datas['property_id'];
                $property_admin_arr['account']=$datas['account'];
                $property_admin_arr['pwd']=$datas['password'];
                $property_admin_arr['realname']=$datas['name'];
                $property_admin_arr['phone']=$datas['phone'];
                $property_admin_arr['wid']=$wid;
                if(isset($datas['menus'])){
                    $property_admin_arr['menus']=$datas['menus'];
                }else{
                    $property_admin_arr['menus']='';
                }
                $property_admin_arr['remarks']=$datas['remarks'];
                $property_admin_arr['time']=time();
                $property_admin_arr['wid']=$wid;

                $relation_id = $propertyAdminDb->addData($property_admin_arr);
                if($relation_id>0){
                    $this->HouseWorker->editData(array('wid'=>$wid),array('relation_id'=>$relation_id));
                }
                return ['error'=>true,'msg'=>'添加成功！','wid'=>$wid];
            }
            elseif($xtype=='village'){
                //小区
                $houseAdminDb = new HouseAdmin();
                $houseAdminWhere=array('account'=>$datas['account']);
                $houseAdminArr=$houseAdminDb->getOne($houseAdminWhere);
                if ($houseAdminArr && !$houseAdminArr->isEmpty()) {
                    $houseAdminArr=$houseAdminArr->toArray();
                    if(($houseAdminArr['status']==1) || ($houseAdminArr['wid']>0)){
                        return ['error'=>false,'msg'=>'该人员【'.$datas['account'].'】账号已存在！请换个账号。'];
                    }
                }
                $wid=$this->HouseWorker->addData($datas);
                if(empty($wid) || $wid<1){
                    return ['error'=>false,'msg'=>'组织架构数据保存失败了！'];
                }
                $house_admin_arr=array();
                $house_admin_arr['village_id']=$datas['village_id'];
                $house_admin_arr['account']=$datas['account'];
                $house_admin_arr['pwd']=$datas['password'];
                $house_admin_arr['realname']=$datas['name'];
                if(isset($datas['menus'])){
                    $house_admin_arr['menus']=$datas['menus'];
                }else{
                    $house_admin_arr['menus']='';
                }
                if(isset($datas['group_id'])){
                    $house_admin_arr['group_id']=$datas['group_id'];
                }else{
                    $house_admin_arr['group_id']='';
                }
                $house_admin_arr['phone']=$datas['phone'];
                $house_admin_arr['remarks']=$datas['remarks'];
                $house_admin_arr['time']=time();
                $house_admin_arr['wid']=$wid;
                $house_admin_arr['email']='';
                $house_admin_arr['last_ip']='';
                $house_admin_arr['last_time']='';
                $house_admin_arr['login_count']='';
                $house_admin_arr['device_id']='';
                if($is_worker_admin<1){
                    $house_admin_arr['status']=2;
                }else{
                    $house_admin_arr['status']=1;
                }
                $houseAdminDb = new HouseAdmin();
                $relation_id = $houseAdminDb->addData($house_admin_arr);
                if($relation_id>0){
                    $this->HouseWorker->editData(array('wid'=>$wid),array('relation_id'=>$relation_id));
                }
            }
            return ['error'=>true,'msg'=>'添加成功！','wid'=>$wid];
        }

    }

    //保存和更新工作人员数据
    public function synAdminToWorker($village_id=0,$admin_id=0,$department_id=0,$property_id=0){
        $houseAdminDb = new HouseAdmin();
        $houseAdminWhere=array('id'=>$admin_id,'village_id'=>$village_id);
        $houseAdminArr=$houseAdminDb->getOne($houseAdminWhere);
        if ($houseAdminArr && !$houseAdminArr->isEmpty()) {
            $houseAdminArr=$houseAdminArr->toArray();
            $whereArr=array('account'=>$houseAdminArr['account'],'is_del'=>0);
            $worker=$this->HouseWorker->get_one($whereArr);
            if(!empty($worker) && !$worker->isEmpty()){
                throw new \think\Exception('要同步的数据账号已经存在了！');
            }else{
                $propertyGroupWhere=array('id'=>$department_id,'property_id'=>$property_id);
                $departmentObj=$this->PropertyGroup->getOne($propertyGroupWhere);
                $type=-1;
                if($departmentObj && !$departmentObj->isEmpty()){
                    $department=$departmentObj->toArray();
                    if($department['section_status']!==0 && $department['section_status'] == null ){
                        $type=-1;
                    }else{
                        $type = intval($department['section_status'])>=0 ? intval($department['section_status']) : -1;
                    }
                }
                $datas=array();
                $datas['village_id']=$village_id;
                $datas['phone']=$houseAdminArr['phone'];
                $datas['name']=$houseAdminArr['realname'];
                $datas['status']=1;
                $datas['create_time']=time();
                $datas['type']=$type;
                $datas['num']=0;
                $datas['gender']=0;
                $datas['property_id']=$property_id;
                $datas['people_type']=1;
                $datas['department_id']=$department_id;
                $datas['account']=$houseAdminArr['account'];
                $datas['password']=$houseAdminArr['pwd'];
                $datas['remarks']=$houseAdminArr['remarks'];
                $datas['menus']=!empty($houseAdminArr['menus']) ? $houseAdminArr['menus']:'';
                $datas['group_id']= $houseAdminArr['group_id'];
                $datas['xtype']= 2;
                $datas['relation_id']= $admin_id;
                $wid=$this->HouseWorker->addData($datas);
                if(empty($wid) || $wid<1){
                    throw new \think\Exception('同步组织架构数据保存失败了！');
                }
                $upres = $houseAdminDb->save_one(['id'=>$admin_id],['wid'=>$wid]);
                return ['wid'=>$wid];
            }
        }else{
            throw new \think\Exception('要同步的数据不存在！');
        }

    }

}