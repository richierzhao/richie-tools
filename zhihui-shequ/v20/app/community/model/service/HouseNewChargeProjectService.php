<?php

namespace app\community\model\service;

use app\community\model\db\HouseNewCharge;
use app\community\model\db\HouseNewChargeNumber;
use app\community\model\db\HouseNewChargeProject;
use app\community\model\db\HouseNewChargeRule;
use app\community\model\db\HouseNewChargeTime;
use app\traits\CommonLogTraits;

class HouseNewChargeProjectService{


    protected $HouseNewChargeProject;
    protected $HouseNewChargeNumber;
    protected $HouseNewChargeService;
    protected $HouseNewChargeRule;

	use CommonLogTraits;

    public function __construct()
    {
        $this->HouseNewChargeRule = new HouseNewChargeRule();
        $this->HouseNewChargeProject =  new HouseNewChargeProject();
        $this->HouseNewChargeNumber =  new HouseNewChargeNumber();
        $this->HouseNewChargeService =  new HouseNewChargeService();
    }

    /**
     * 收费项目列表
     * @author: liukezhu
     * @date : 2021/6/10
     * @param $param
     * @return mixed
     */
    public function getList($param){
        $limit = 20;
        $where[]=[ 'p.village_id','=',$param['from_id']];
        $where[]=['p.status', 'in', '1,2'];
        if(intval($param['page']) > 0){
           $page = isset($param['page']) && $param['page'] ? $param['page'] : 0;
           if(isset($param['keyword']) && !empty($param['keyword'])){
               $where[] = ['p.name','like','%'.$param['keyword'].'%'];
           }
           $list = $this->HouseNewChargeProject->getList($where,'p.id,p.name,c.charge_number_name as subject,p.status,p.type,c.charge_type','p.id desc',$page,$limit);
           $count = $this->HouseNewChargeProject->getCount($where);
           $data['list'] = $list;
           $data['total_limit'] = $limit;
           $data['count'] = $count;
           $serviceHouseNewPorperty = new HouseNewPorpertyService();
           $isSoftwareMew = isSoftwareMew();
           if ($isSoftwareMew) {
               $oldVersion = '';
           } else {
               $takeEffectTimeJudge = $serviceHouseNewPorperty->getTakeEffectTimeJudge($param['property_id']);
               if ($takeEffectTimeJudge) {
                   $oldVersion = cfg('site_url').'/v20/public/platform/#/village/village.iframe/house_village_money_money_list/requestType=oldVersion';
               } else {
                   $oldVersion = '';
               }
           }
           $data['oldVersion'] = $oldVersion;
        }else{
            $list = $this->HouseNewChargeProject->getList($where,'p.id,p.name,c.charge_number_name as subject,p.status,p.type','p.id desc');
            $data['list'] = $list;
       }
        foreach ($data['list'] as &$value){
            $value['type_txt'] = in_array($value['charge_type'],['water','electric','gas']) ? '-' : (($value['type'] != 2) ? "一次性费用" : "周期性费用");
        }
        return $data;
    }

    /**
     * 收费项目列表
     * @author: lijie
     * @date : 2021/6/10
     * @param array $where
     * @param bool $field
     * @param string $order
     * @return mixed
     */
    public function getLists($where=[],$field=true,$order='p.id desc')
    {
        $data = $this->HouseNewChargeProject->getList($where,$field,$order,0);
        return $data;
    }
    
    public function getProjectList($where=[],$field=true,$order='id desc')
    {
        $data = $this->HouseNewChargeProject->getLists($where,$field,$order,0);
        return $data;
    }

    /**
     * 获取收费科目
     * @author: liukezhu
     * @date : 2021/6/11
     * @param $property_id
     * @return array|\think\Collection
     */
    public function getSubject($property_id){
        $where[]=[ 'property_id','=',$property_id];
        $where[]=['status', '=', 1];
        $list=$this->HouseNewChargeNumber->getList($where,'id,charge_type as type,charge_number_name as name');
        if(!empty($list)){
            $list=$list->toArray();
        }
        if($list){
            foreach ($list as &$v){
                $status=1;
                if(in_array($v['type'],['water','electric','gas'])){
                    $status=0;
                }
                $v['status']=$status;
            }
            unset($v);
        }
        return $list;
    }

    public function getIcon($type){
       $img= $this->HouseNewChargeService->charge_img;
       $url='';
       if(isset($img[$type]) && !empty($img[$type])){
           $url= cfg('site_url').$img[$type];
       }
       return $url;
    }

    /**
     * 添加收费项目
     * @author: liukezhu
     * @date : 2021/6/11
     * @param $param
     * @return int|string
     */
    public function add($param){
        $dbHouseNewChargeNumber=$this->HouseNewChargeNumber->getColumn(['id'=>$param['subject_id'],'status'=>1],'charge_type');
        if(empty($dbHouseNewChargeNumber)){
            throw new \think\Exception("该收费科目不存在");
        }
        if(!in_array($dbHouseNewChargeNumber[0],['water','electric','gas']) && empty($param['type'])){
            throw new \think\Exception("请选择收费模式");
        }
        $param['add_time']=time();

	    $queuData = [
		    'logData' => [
			    'tbname' => '新版收费-收费项目表',
			    'table'  => 'house_new_charge_project',
			    'client' => '小区后台',
			    'trigger_path' => '收费管理->收费项目管理',
			    'trigger_type' => $this->getAddLogName(),
			    'addtime'      => time(),
			    'village_id'   => $param['village_id']
		    ],
		    'newData' => $param,
		    'oldData' => []
	    ];
		$this->laterLogInQueue($queuData);

        return  $this->HouseNewChargeProject->addFind($param);
    }

    /**
     * 编辑收费项目
     * @author: liukezhu
     * @date : 2021/6/11
     * @param $param
     * @param bool $id
     * @return bool
     */
    public function edit($param,$id=false){
        $list= $this->HouseNewChargeProject->getOne([
            'id'=>$param['id'],
            'village_id'=>$param['village_id']
        ]);
        if(!$list){
            return false;
        }
        $list=$list->toarray();
	    $listCopy = $list;
        if($id){
            $data=array(
                'name'=>$param['name'],
                'img'=>$param['img'],
                'status'=>$param['status'],
                'refund_period'=>$param['refund_period'],
                'update_time'=>time(),
            );
            $list=$this->HouseNewChargeProject->editFind(['id'=>$id,'village_id'=>$param['village_id']],$data);

	        $queuData = [
		        'logData' => [
			        'tbname' => '新版收费-收费项目表',
			        'table'  => 'house_new_charge_project',
			        'client' => '小区后台',
			        'trigger_path' => '收费管理->收费项目管理',
			        'trigger_type' => $this->getUpdateNmae(),
			        'addtime'      => time(),
			        'village_id'   => $param['village_id']
		        ],
		        'newData' => $data,
		        'oldData' => $listCopy
	        ];
	        $this->laterLogInQueue($queuData);

        }else{
            $subject=$this->HouseNewChargeNumber->getColumn(['id'=>$list['subject_id']],'charge_number_name')[0];
            $list=array(
                'id'=>$list['id'],
                'name'=>$list['name'],
                'img'=>replace_file_domain($list['img']),
                'type'=>$list['type'],
                'refund_period'=>$list['refund_period'],
                'status'=>$list['status'],
                'subject_name'=>$subject,
                'typeStatus'=>(empty($list['type']) ? false : true)
            );
        }
        return $list;
    }


    /**
     * 删除收费项目
     * @author: zhubaodi
     * @date : 2021/11/22
     * @param $param
     * @param bool $id
     */
    public function del($param,$id=false){
        $list= $this->HouseNewChargeProject->getOne([
            'id'=>$param['id'],
            'village_id'=>$param['village_id']
        ]);
        if(!$list){
            throw new \think\Exception("该收费项目不存在，无法删除");
        }
        $where[] = ['village_id', '=', $param['village_id']];
        $where[] = ['status', 'in', '1,2'];
        $where[] = ['charge_project_id', '=', $param['id']];
        $rule_list = $this->HouseNewChargeRule->getList($where, 'id,charge_name', 'id desc');
        $res=0;
        if (empty($rule_list)){
            $data=array(
                'status'=>4,
                'update_time'=>time(),
            );
            $res=$this->HouseNewChargeProject->editFind(['id'=>$param['id'],'village_id'=>$param['village_id']],$data);

	        $queuData = [
		        'logData' => [
			        'tbname' => '新版收费-收费项目表',
			        'table'  => 'house_new_charge_project',
			        'client' => '小区后台',
			        'trigger_path' => '收费管理->收费项目管理',
			        'trigger_type' => $this->getDeleteName(),
			        'addtime'      => time(),
			        'village_id'   => $param['village_id']
		        ],
		        'newData' => $data,
		        'oldData' => $list
	        ];
	        $this->laterLogInQueue($queuData);

        }else{
            $rule_list=$rule_list->toArray();
            if (empty($rule_list)){
                $data=array(
                    'status'=>4,
                    'update_time'=>time(),
                );
                $res=$this->HouseNewChargeProject->editFind(['id'=>$param['id'],'village_id'=>$param['village_id']],$data);
	            $queuData = [
		            'logData' => [
			            'tbname' => '新版收费-收费项目表',
			            'table'  => 'house_new_charge_project',
			            'client' => '小区后台',
			            'trigger_path' => '收费管理->收费项目管理',
			            'trigger_type' => $this->getDeleteName(),
			            'addtime'      => time(),
			            'village_id'   => $param['village_id']
		            ],
		            'newData' => $data,
		            'oldData' => $list
	            ];
	            $this->laterLogInQueue($queuData);
            }else{

                throw new \think\Exception('该收费项目现在已关联（'.count($rule_list).'）条收费标准，请到【收费标准管理】里先删除收费标准”！！');
            }
        }

        return $res;
    }


    /**
     * 编辑收费设置
     * @author:zhubaodi
     * @date_time: 2021/6/16 14:27
     */
    public function editChargeSet($data){

        /*if (empty($data['refund_term'])&&$data['call_date']&&$data['call_type']){
            throw new \think\Exception("请先填写相关参数，"); // 目前不知道当时出于什么原因考虑，不允许填写空 暂时注释
        }*/

        $db_charge=new HouseNewCharge();
        $chargeInfo=$db_charge->get_one(['village_id'=>$data['village_id']]);
        if (empty($chargeInfo)){
            $chargeData=[
                'village_id'=>$data['village_id'],
                'refund_term'=>$data['refund_term'],
                'call_date'=>$data['call_date'],
                'call_type'=>$data['call_type'],
                'is_combine'=>$data['is_combine'],
                'add_time'=>time(),
                'update_time'=>time(),
            ];
            $charge_id=$db_charge->addOne($chargeData);

	        $queuData = [
		        'logData' => [
			        'tbname' => '物业新版收费管理设置表',
			        'table'  => 'house_new_charge',
			        'client' => '小区后台',
			        'trigger_path' => '收费管理->收费设置',
			        'trigger_type' => $this->getAddLogName(),
			        'addtime'      => time(),
			        'village_id'   => $data['village_id']
		        ],
		        'newData' => $chargeData,
		        'oldData' => []
	        ];



        }else{
            $chargeData=[
                'village_id'=>$data['village_id'],
                'refund_term'=>$data['refund_term'],
                'call_date'=>$data['call_date'],
                'call_type'=>$data['call_type'],
                'is_combine'=>$data['is_combine'],
                'add_time'=>time(),
                'update_time'=>time(),
            ];
            $charge_id=$db_charge->save_one(['id'=>$chargeInfo['id']],$chargeData);
	        $queuData = [
		        'logData' => [
			        'tbname' => '物业新版收费管理设置表',
			        'table'  => 'house_new_charge',
			        'client' => '小区后台',
			        'trigger_path' => '收费管理->收费设置',
			        'trigger_type' => $this->getUpdateNmae(),
			        'addtime'      => time(),
			        'village_id'   => $data['village_id']
		        ],
		        'newData' => $chargeData,
		        'oldData' => $chargeInfo
	        ];
        }
		$this->laterLogInQueue($queuData);
        return $charge_id;

    }
    /**
     * 查询收费设置
     * @author:zhubaodi
     * @date_time: 2021/6/16 14:27
     */
    public function getChargeSetInfo($village_id){
        $db_charge=new HouseNewCharge();
        $chargeInfo=$db_charge->get_one(['village_id'=>$village_id]);
        return $chargeInfo;
    }

    /**
     * 收费项目信息
     * @author lijie
     * @date_time 2021/11/23
     * @param array $where
     * @param bool $field
     * @return array|\think\Model|null
     */
    public function getProjectInfo($where=[],$field=true)
    {
        $data = $this->HouseNewChargeProject->getOne($where,$field);
        return $data;
    }

    /**
     * 获取一条指定条件的收费项目
     * @param $where
     * @param string $field
     * @return array|\think\Model
     * @author cc
     */
    public function getOneChargeProject($where,$field= '*')
    {
        return  $this->HouseNewChargeProject->getOne($where,$field);
    }

    /**
     * 假删除收费项目
     * @return array|\think\Model
     * @author cc
     */
    public function deleteChargeProject($where)
    {
        $data['status'] = 4;
        $data['update_time'] = time();
        return  $this->HouseNewChargeProject->editFind($where,$data);
    }
}