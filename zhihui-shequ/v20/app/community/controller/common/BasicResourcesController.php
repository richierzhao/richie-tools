<?php
/**
 * 街道社区物业小区公共基础资源接口
 * Created by PhpStorm.
 * User: wanzy
 * DateTime: 2021/6/11 9:36
 */

namespace app\community\controller\common;


use app\community\controller\CommunityBaseController;
use app\community\model\service\HouseMeterService;

class BasicResourcesController extends CommunityBaseController
{

    /**
     * 查询省市区
     * @param integer $type
     * @param integer $pid
     * @author:zhubaodi
     * @date_time: 2021/4/25 16:40
     */
    public  function getAreaList(){
        $type=$this->request->param('type', '', 'intval');
        $pid=$this->request->param('pid', '', 'intval');
        $serviceHouseMeter = new HouseMeterService();
        $measure_id = $serviceHouseMeter->getAreasList($type, $pid);
        return api_output(0, $measure_id);
    }

    /**
     * 查询街道社区
     * @param integer $type
     * @param integer $pid
     * @author:zhubaodi
     * @date_time: 2021/4/25 16:40
     */
    public  function getCommunityList(){
        $type=$this->request->param('type', '', 'intval');
        $pid=$this->request->param('pid', '', 'intval');
        $serviceHouseMeter = new HouseMeterService();
        $measure_id = $serviceHouseMeter->getCommunityList($type, $pid);
        return api_output(0, $measure_id);
    }

    /**
     * 查询小区
     * @param integer $pid
     * @author:zhubaodi
     * @date_time: 2021/4/25 16:40
     */
    public  function getVillageList(){
        $pid=$this->request->param('pid', '', 'intval');
        $serviceHouseMeter = new HouseMeterService();
        $measure_id = $serviceHouseMeter->getVillageList($pid);
        return api_output(0, $measure_id);
    }

    /**
     * 查询楼栋
     * @param integer $pid
     * @author:zhubaodi
     * @date_time: 2021/4/25 16:40
     */
    public  function getSingleList(){
        $pid=$this->request->param('pid', '', 'intval');
        $serviceHouseMeter = new HouseMeterService();
        $measure_id = $serviceHouseMeter->getSingleList($pid);
        return api_output(0, $measure_id);
    }

    public  function getSingleListByVillage(){
        $charge_type = $this->request->param('charge_type');
        $project_id = $this->request->param('project_id');
        $rule_id = $this->request->param('rule_id');
        $village_id = $this->adminUser['village_id'];
        $xtype = $this->request->param('xtype','','trim');
        $serviceHouseMeter = new HouseMeterService();
        if($xtype=='public_area'){
            $whereArr=array(array('village_id','=',$village_id),array('status','=',1));
            $fieldStr='public_area_id,public_area_name,village_id';
            $publicAreaList=$serviceHouseMeter->getHouseVillagePublicAreaList($whereArr,$fieldStr);
            return api_output(0, $publicAreaList);
        }
        $param = [
            'charge_type' => $charge_type,
            'project_id' => $project_id,
            'rule_id' => $rule_id,
        ];
        $measure_id = $serviceHouseMeter->getSingleList($village_id,$param);
        return api_output(0, $measure_id);
    }

    /**
     * 查询单元
     * @param integer $pid
     * @author:zhubaodi
     * @date_time: 2021/4/25 16:40
     */
    public  function getFloorList(){
        $charge_type = $this->request->param('charge_type');
        $project_id = $this->request->param('project_id');
        $rule_id = $this->request->param('rule_id');
        $pid=$this->request->param('pid', '', 'intval');
        $serviceHouseMeter = new HouseMeterService();
        $param = [
            'charge_type' => $charge_type,
            'project_id' => $project_id,
            'rule_id' => $rule_id,
        ];
        $measure_id = $serviceHouseMeter->getFloorList($pid,$param);
        return api_output(0, $measure_id);
    }
    /**
     * 查询楼层
     * @param integer $pid
     * @author:zhubaodi
     * @date_time: 2021/4/25 16:40
     */
    public  function getLayerList(){
        $charge_type = $this->request->param('charge_type');
        $project_id = $this->request->param('project_id');
        $rule_id = $this->request->param('rule_id');
        $pid=$this->request->param('pid', '', 'intval');
        $serviceHouseMeter = new HouseMeterService();
        $param = [
            'charge_type' => $charge_type,
            'project_id' => $project_id,
            'rule_id' => $rule_id,
        ];
        $measure_id = $serviceHouseMeter->getLayerList($pid,$param);
        return api_output(0, $measure_id);
    }

    /**
     * 查询楼层
     * @param integer $pid
     * @author:zhubaodi
     * @date_time: 2021/4/25 16:40
     */
    public  function getLayerSingleList(){
        $pid=$this->request->param('pid', '', 'intval');
        $serviceHouseMeter = new HouseMeterService();
        $measure_id = $serviceHouseMeter->getLayerSingleList($pid);
        return api_output(0, $measure_id);
    }
    /**
     * 查询房间
     * @param integer $pid
     * @author:zhubaodi
     * @date_time: 2021/4/25 16:40
     */
    public  function getVacancyList(){
        $charge_type = $this->request->param('charge_type');
        $project_id = $this->request->param('project_id');
        $rule_id = $this->request->param('rule_id');
        $pid=$this->request->param('pid', '', 'intval');
        $serviceHouseMeter = new HouseMeterService();
        $param = [
            'charge_type' => $charge_type,
            'project_id' => $project_id,
            'rule_id' => $rule_id,
        ];
        $measure_id = $serviceHouseMeter->getVacancyList($pid,$param);
        return api_output(0, $measure_id);
    }

}