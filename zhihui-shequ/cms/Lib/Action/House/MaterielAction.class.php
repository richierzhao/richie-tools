<?php
/**
 * Created by PhpStorm.
 * User: wanzy
 * Date: 2020/1/7
 * Time: 10:40
 * 物料管理
 */

class MaterielAction extends BaseAction{
    public $materiel_size = 10; // 图片大小 默认10M

    public function index(){
        $where = array('status' => 0);
        $where['from_id'] = $this->house_session['village_id'];
        $d_materiel_type_msg = M('Materiel_type_msg');
        $count = $d_materiel_type_msg->where($where)->count();
        $pageSize = 20;
        import('@.ORG.merchant_page');
        $p = new Page($count, $pageSize, 'page');
        $list = $d_materiel_type_msg->field('type_id,type_name,stock_num, checkout_num, stock_num-checkout_num as surplus_num')->where($where)->order('`type_id` DESC')->limit($p->firstRow . ',' . $p->listRows)->select();

        $pagebar = $p->show();
        $totalPage = ceil($count / $pageSize);

        $this->assign('list' , $list);
        $this->assign('pagebar' , $pagebar);
        $this->assign('totalPage' , $totalPage);

        $this->display();
    }

    // 添加物料类型
    public function add() {
        $type_id = I('type_id', '', 'intval');
        $d_materiel_type_msg = M('Materiel_type_msg');
        if(IS_POST){
            $type_name = I('type_name', '', 'trim');
            if (!$type_name) {
                $this->error('名称不能为空！');
            }
            $data = array(
                'type_name' => $type_name
            );
            if ($type_id) {
                $data['last_time'] = time();
                $add_id = $d_materiel_type_msg->where(array('type_id' => $type_id))->data($data)->save();
                if ($add_id) {
                    $msg = array(
                        'message' => '编辑成功！',
                        'status' => 1
                    );
                    $this->ajaxReturn($msg);
                } else {
                    $this->error('编辑失败！');
                }
            } else {
                $data['add_time'] = time();
                $data['from_id'] = $this->house_session['village_id'];
                $data['other_id'] = $this->house_session['property_id']?$this->house_session['property_id']:0;
                $add_id = $d_materiel_type_msg->data($data)->add();
                if ($add_id) {
                    $msg = array(
                        'message' => '添加成功！',
                        'status' => 1
                    );
                    $this->ajaxReturn($msg);
                } else {
                    $this->error('添加失败！');
                }
            }
        } else {
            if ($type_id && $type_id>0) {
                $type_msg = $d_materiel_type_msg->where(array('type_id' => $type_id))->find();
                $this->assign('type_msg' , $type_msg);
            }
        }
        $this->display();
    }

    // 入库
    public function warehousing_index() {
        $type_id = I('type_id', '', 'intval');
        if (empty($type_id)) {
            $list = array();
            $pagebar = '';
            $totalPage = 0;
        } else {
            $where = array('type_id' => $type_id);
            $d_materiel_warehousing = M('Materiel_warehousing');
            $count = $d_materiel_warehousing->where($where)->count();
            $pageSize = 20;
            import('@.ORG.merchant_page');
            $p = new Page($count, $pageSize, 'page');
            $list = $d_materiel_warehousing->field(true)->where($where)->order('`type_id` DESC')->limit($p->firstRow . ',' . $p->listRows)->select();

            $pagebar = $p->show();
            $totalPage = ceil($count / $pageSize);
        }

        $this->assign('list' , $list);
        $this->assign('pagebar' , $pagebar);
        $this->assign('totalPage' , $totalPage);
        if ($type_id && $type_id>0) {
            $d_materiel_type_msg = M('Materiel_type_msg');
            $type_msg = $d_materiel_type_msg->where(array('type_id' => $type_id))->find();
            $this->assign('type_msg' , $type_msg);
        }
        $this->display();
    }

    // 入库添加
    public function warehousing_add() {
        $type_id = I('type_id', '', 'intval');
        $id = I('id', '', 'intval');
        $d_materiel_warehousing = M('Materiel_warehousing');
        if(IS_POST){
            if (!$type_id || $type_id<=0) {
                $this->error('请先关联物料类别！');
            }
            $num = I('num', '', 'intval');
            if (!$num || $num<=0) {
                $this->error('请填写大于0的物料数量！');
            }
            $price = I('price', '0', 'floatval');
            if ($price<0) {
                $this->error('请填写不小于0的物料价格！');
            }
            $maintenance_time = I('maintenance_time', '', 'intval');
            $warehousing_time = I('warehousing_time', '');
            $supplier_name = I('supplier_name', '', 'trim');
            $supplier_phone = I('supplier_phone', '', 'trim');
            $remark = I('remark', '', 'trim');
            if ($warehousing_time) {
                $warehousing_time = strtotime($warehousing_time);
            }

            $data = array(
                'type_id' => $type_id,
                'num' => $num,
                'price' => $price,
                'maintenance_time' => $maintenance_time,
                'warehousing_time' => $warehousing_time,
                'supplier_name' => $supplier_name,
                'supplier_phone' => $supplier_phone,
                'remark' => $remark,
            );
            if ($id) {
                $data['last_time'] = time();
                unset($data['num']);
                $add_id = $d_materiel_warehousing->where(array('id' => $id))->data($data)->save();
                if ($add_id) {
                    $msg = array(
                        'message' => '编辑成功！',
                        'status' => 1
                    );
                    $this->ajaxReturn($msg);
                } else {
                    $this->error('编辑失败！');
                }
            } else {
                $data['add_time'] = time();
                $add_id = $d_materiel_warehousing->data($data)->add();
                if ($add_id) {
                    // 添加成功  同步添加 对应物料 入库数量
                    $d_materiel_type_msg = M('Materiel_type_msg');
                    $d_materiel_type_msg->where(array('type_id' => $type_id))->setInc('stock_num', $num);
                    $msg = array(
                        'message' => '添加成功！',
                        'status' => 1
                    );
                    $this->ajaxReturn($msg);
                } else {
                    $this->error('添加失败！');
                }
            }
        } else {
            if ($id && $id>0) {
                $msg = $d_materiel_warehousing->where(array('id' => $id))->find();
                if ($msg['warehousing_time']) {
                    $msg['warehousing_time'] = date('Y-m-d H:i',$msg['warehousing_time']);
                }
                $this->assign('msg' , $msg);
            } elseif (!$type_id) {
                $this->error('请选择正确路径跳转！');
            }
        }
        $this->display();
    }


    // 出库
    public function checkout_index() {
        $type_id = I('type_id', '', 'intval');
        if (empty($type_id)) {
            $list = array();
            $pagebar = '';
            $totalPage = 0;
        } else {
            $where = array('mc.type_id' => $type_id, 'mc.receive_type'=>0);
            $d_materiel_checkout_list = M('Materiel_checkout_list');
            $count = $d_materiel_checkout_list->join('as cl LEFT JOIN '.C('DB_PREFIX').'materiel_checkout as mc ON cl.checkout_id=mc.id')->where($where)->count();
            $pageSize = 20;
            import('@.ORG.merchant_page');
            $p = new Page($count, $pageSize, 'page');
            $field = 'mc.type_id, mc.type_id, mc.receive_name, mc.receive_phone, mc.receive_time, mc.remark, mc.confirm_status, cl.repair_num, cl.status, cl.id';
            $list = $d_materiel_checkout_list->join('as cl LEFT JOIN '.C('DB_PREFIX').'materiel_checkout as mc ON cl.checkout_id=mc.id')->field($field)->where($where)->order('`type_id` DESC')->limit($p->firstRow . ',' . $p->listRows)->select();

            $pagebar = $p->show();
            $totalPage = ceil($count / $pageSize);
        }
        $this->assign('list' , $list);
        $this->assign('pagebar' , $pagebar);
        $this->assign('totalPage' , $totalPage);
        if ($type_id && $type_id>0) {
            $d_materiel_type_msg = M('Materiel_type_msg');
            $type_msg = $d_materiel_type_msg->where(array('type_id' => $type_id))->find();
            $this->assign('type_msg' , $type_msg);
        }
        $this->display();
    }


    // 出库添加
    public function checkout_add() {
        $type_id = I('type_id', '', 'intval');
        $id = I('id', '', 'intval');
        $d_materiel_checkout = M('Materiel_checkout');
        if(IS_POST){
            if (!$type_id || $type_id<=0) {
                $this->error('请先关联物料类别！');
            }
            $receive_id = I('receive_id', '0', 'intval');
            if ($receive_id<0) {
                $this->error('请选择领用人！');
            }
            $receive_num = I('receive_num', '', 'intval');
            if (!$receive_num || $receive_num<=0) {
                $this->error('请填写大于0的领取数量！');
            }
            $d_materiel_type_msg = M('Materiel_type_msg');
            $where['type_id'] = $type_id;
            $type_msg = $d_materiel_type_msg->field('type_id,type_name,stock_num, checkout_num, stock_num-checkout_num as surplus_num')->where($where)->find();
            if($type_msg && intval($type_msg['surplus_num']) < $receive_num) {
                $this->error("当前不能领取{$receive_num}份，剩余库存为{$type_msg['surplus_num']}份！");
            } elseif (!$type_msg) {
                $this->error('领取物料不存在或者已经被删除！');
            }

            $receive_phone = I('receive_phone', '');
            $receive_name = I('receive_name', '');
            $receive_time = I('receive_time', '', 'trim');
            $remark = I('remark', '', 'trim');
            if ($receive_time) {
                $receive_time = strtotime($receive_time);
            }
            if (!$receive_name) {
                $d_house_worker = M('House_worker');
                $house_worker = $d_house_worker->where(array('wid' => $receive_id))->field('wid,name,nickname,phone')->find();
                if ($house_worker && $house_worker['name']) {
                    $receive_name = $house_worker['name'];
                } elseif ($house_worker && $house_worker['nickname']) {
                    $receive_name = $house_worker['nickname'];
                }
                if (!$receive_phone && $house_worker && $house_worker['phone']) {
                    $receive_phone = $house_worker['phone'];
                }
            }
            $data = array(
                'type_id' => $type_id,
                'receive_id' => $receive_id,
                'receive_num' => $receive_num,
                'receive_phone' => $receive_phone,
                'receive_name' => $receive_name,
                'receive_time' => $receive_time,
                'remark' => $remark,
            );
            if ($id) {
                $data['last_time'] = time();
                unset($data['receive_num']);
                $add_id = $d_materiel_checkout->where(array('id' => $id))->data($data)->save();
                if ($add_id) {
                    $msg = array(
                        'message' => '编辑成功！',
                        'status' => 1
                    );
                    $this->ajaxReturn($msg);
                } else {
                    $this->error('编辑失败！');
                }
            } else {
                $data['add_time'] = time();
                $add_id = $d_materiel_checkout->data($data)->add();
                if ($add_id) {
                    // 添加成功  同步添加 对应物料 出库数量
                    $d_materiel_type_msg = M('Materiel_type_msg');
                    $d_materiel_type_msg->where(array('type_id' => $type_id))->setInc('checkout_num', $receive_num);
                    // 出库成功 同步生成等数量的 物料出库详细
                    $detail = array(
                        'checkout_id' => $add_id,
                        'status' => 0,
                        'add_time' => time()
                    );
                    $d_materiel_checkout_list = M('Materiel_checkout_list');
                    $add_all = array();
                    for ($i=0;$i<$receive_num;$i++) {
                        $add_all[]=$detail;
                    }
                    $add_all_id = $d_materiel_checkout_list->addAll($add_all);
                    if (!$add_all_id) {
                        fdump(date('Y-m-d H:i:s'),'api/log/'.date('Ymd').'/checkout_add_err_log',true);
                        fdump($add_all,'api/log/'.date('Ymd').'/checkout_add_err_log',true);
                        fdump($d_materiel_checkout_list->getLastSql(),'api/log/'.date('Ymd').'/checkout_add_err_log',true);
                        fdump($d_materiel_checkout_list->getDbError(),'api/log/'.date('Ymd').'/checkout_add_err_log',true);
                        fdump('-----行数---'.__LINE__,'api/log/'.date('Ymd').'/checkout_add_err_log',true);
                    }
                    // 给对应的领取者发消息
                    // 获取下 相关工作人员
                    if ($type_id && $type_id>0) {
                        $d_materiel_type_msg = M('Materiel_type_msg');
                        $type_msg = $d_materiel_type_msg->where(array('type_id' => $type_id))->find();
                    }
                    $d_house_worker = M('House_worker');
                    $worker = $d_house_worker->where(array('wid' => $receive_id))->find();
                    $first = '领用物料通知';
                    $remark = '点击查看并确认';
                    if ($type_msg) {
                        $keyword1 = '领取物料【' . $type_msg['type_name'].'】';
                    } else {
                        $keyword1 = '领取物料';
                    }
                    $base_url = D('House_village')->base_url;
                    $href = $this->config['site_url'].$base_url . 'pages/village/commonly_used/pickUpMaterials?receive_id='.$receive_id;
                    $keyword2 = '待领取者确认';
//                    $data = array(
//                        'tempKey' => 'OPENTM400166399',
//                        'dataArr' => array(
//                            'href' => $href,
//                            'wecha_id' => $worker['openid'],
//                            'first' => $first,
//                            'keyword1' => $keyword1,
//                            'keyword2' =>$keyword2,
//                            'keyword3' => date("Y年m月d日 H:i"),
//                            'remark' => $remark
//                        )
//                    );
//                    $token_info = D('Property_group')->send_msg('work', $val['wid'], $data, $token_info);
                    if ($worker['openid']) {
                        $model = new templateNews(C('config.wechat_appid'), C('config.wechat_appsecret'));
                        $model->sendTempMsg('OPENTM400166399',
                            array(
                                'href' => $href,
                                'wecha_id' => $worker['openid'],
                                'first' => $first,
                                'keyword1' => $keyword1,
                                'keyword2' => $keyword2,
                                'keyword3' => date("Y年m月d日 H:i"),
                                'remark' => $remark
                            )
                        );
                    }
                    $msg = array(
                        'message' => '添加成功！',
                        'status' => 1
                    );
                    $this->ajaxReturn($msg);
                } else {
                    $this->error('添加失败！');
                }
            }
        } else {
            if ($id && $id>0) {
                $msg = $d_materiel_checkout->where(array('id' => $id))->find();
                if ($msg['receive_time']) {
                    $msg['receive_time'] = date('Y-m-d H:i',$msg['receive_time']);
                }
                $this->assign('msg' , $msg);
            } elseif (!$type_id) {
                $this->error('请选择正确路径跳转！');
            }
            // 获取下 相关工作人员
            $d_house_worker = M('House_worker');
            $where_worker = array(
                'is_del' => 0,
                'status' => 1,
            );
            if ($this->house_session['village_id']) {
                $where_worker['village_id'] = $this->house_session['village_id'];
            } elseif ($this->house_session['property_id']) {
                $where_worker['property_id'] = $this->house_session['property_id'];
            }
            $worker_list = $d_house_worker->where($where_worker)->field('wid,name,nickname,phone')->select();
            foreach ($worker_list as &$val) {
                if (!$val['name'] && $val['nickname']) {
                    $val['name'] = $val['nickname'];
                }
            }
            $this->assign('worker_list' , $worker_list);

        }
        $this->display();
    }

    // 编辑出库详情记录
    public function checkout_list_edit() {
        $type_id = I('type_id', '', 'intval');
        $id = I('id', '', 'intval');
        $d_materiel_checkout_list = M('Materiel_checkout_list');
        if(IS_POST){
            if (!$id || $id<=0) {
                $this->error('请上传修改对象！');
            }
            $status = I('status', '0', 'intval');
            if ($status<0) {
                $this->error('请选择状态！');
            }
            $scrap_reason = I('scrap_reason', '', 'trim');
            if ($status==1 && !$scrap_reason) {
                $this->error('请填写报废原因！');
            }
            if ($status!=1) {
                $scrap_reason = '';
            }
            $data = array(
                'status' => $status,
                'scrap_reason' => $scrap_reason
            );
            $data['last_time'] = time();
            $add_id = $d_materiel_checkout_list->where(array('id' => $id))->data($data)->save();
            if ($add_id) {
                $msg = array(
                    'message' => '编辑成功！',
                    'status' => 1
                );
                $this->ajaxReturn($msg);
            } else {
                $this->error('编辑失败！');
            }
        } else {
            if ($id && $id>0) {
                $where = array(
                    'cl.id' => $id
                );
                $field = 'cl.id, cl.status, cl.scrap_reason, mc.receive_name,mc.receive_time, mc.receive_phone';
                $msg = $d_materiel_checkout_list->field($field)->join('as cl LEFT JOIN '.C('DB_PREFIX').'materiel_checkout as mc ON cl.checkout_id=mc.id')->where($where)->find();
                if ($msg['receive_time']) {
                    $msg['receive_time'] = date('Y-m-d H:i',$msg['receive_time']);
                }
                $this->assign('msg' , $msg);
            } elseif (!$id) {
                $this->error('请选择正确路径跳转！');
            }
            if ($type_id && $type_id>0) {
                $d_materiel_type_msg = M('Materiel_type_msg');
                $type_msg = $d_materiel_type_msg->where(array('type_id' => $type_id))->find();
                $this->assign('type_msg' , $type_msg);
            }

        }
        $this->display();
    }


    // 修理记录
    public function checkout_repair() {

        $type_id = I('type_id', '', 'intval');
        $checkout_list_id = I('id', '', 'intval');
        $where = array('status' => 0);
        if ($checkout_list_id) {
            $where['checkout_list_id'] = $checkout_list_id;
        }

        $where['from_id'] = $this->house_session['village_id'];
        $d_materiel_checkout_repair = M('Materiel_checkout_repair');
        $count = $d_materiel_checkout_repair->where($where)->count();
        $pageSize = 20;
        import('@.ORG.merchant_page');
        $p = new Page($count, $pageSize, 'page');
        $list = $d_materiel_checkout_repair->field(true)->where($where)->order('`id` DESC')->limit($p->firstRow . ',' . $p->listRows)->select();

        $pagebar = $p->show();
        $totalPage = ceil($count / $pageSize);

        $this->assign('list' , $list);
        $this->assign('pagebar' , $pagebar);
        $this->assign('totalPage' , $totalPage);
        if ($type_id && $type_id>0) {
            $d_materiel_type_msg = M('Materiel_type_msg');
            $type_msg = $d_materiel_type_msg->where(array('type_id' => $type_id))->find();
            $this->assign('type_msg' , $type_msg);
        }

        $this->display();
    }

    // 添加维修记录
    public function repair_add() {
        $type_id = I('type_id', '', 'intval');
        $id = I('id', '', 'intval');
        $checkout_list_id = I('checkout_list_id', '', 'intval');
        $d_materiel_checkout_repair = M('Materiel_checkout_repair');
        if(IS_POST){
            if (!$checkout_list_id || $checkout_list_id<=0) {
                $this->error('请先关联出库详情！');
            }
            $repair_money = I('repair_money', '', 'floatval');
            $repair_time = I('repair_time', '', 'trim');
            $remark = I('remark', '', 'trim');
            if ($repair_time) {
                $repair_time = strtotime($repair_time);
            }
            $appendix_file = $_POST['pic'];
            if ($appendix_file) {
                $appendix_file = serialize($appendix_file);
            }



            $data = array(
                'checkout_list_id' => $checkout_list_id,
                'repair_money' => $repair_money,
                'repair_time' => $repair_time,
                'appendix_file' => $appendix_file?$appendix_file:'',
                'remark' => $remark,
            );
            if ($id) {
                $data['last_time'] = time();
                $add_id = $d_materiel_checkout_repair->where(array('id' => $id))->data($data)->save();
                if ($add_id) {
                    // 编辑后每次重新更改总金额
                    $sum_money = $d_materiel_checkout_repair->where(array('checkout_list_id' => $checkout_list_id))->sum('repair_money');
                    if (floatval($sum_money)>0) {
                        $d_materiel_checkout_list = M('Materiel_checkout_list');
                        $d_materiel_checkout_list->where(array('id' => $checkout_list_id))->setField('repair_money', $sum_money);
                    }
                    $msg = array(
                        'message' => '编辑成功！',
                        'status' => 1
                    );
                    $this->ajaxReturn($msg);
                } else {
                    $this->error('编辑失败！');
                }
            } else {
                $data['add_time'] = time();
                $add_id = $d_materiel_checkout_repair->data($data)->add();
                if ($add_id) {
                    // 每添加一条维修记录 自动累加
                    $d_materiel_checkout_list = M('Materiel_checkout_list');
                    $d_materiel_checkout_list->where(array('id' => $checkout_list_id))->setInc('repair_num', 1);
                    // 同时重新计算下金额
                    $sum_money = $d_materiel_checkout_repair->where(array('checkout_list_id' => $checkout_list_id))->sum('repair_money');
                    if (floatval($sum_money)>0) {
                        $d_materiel_checkout_list = M('Materiel_checkout_list');
                        $d_materiel_checkout_list->where(array('id' => $checkout_list_id))->setField('repair_money', $sum_money);
                    }
                    $msg = array(
                        'message' => '添加成功！',
                        'status' => 1
                    );
                    $this->ajaxReturn($msg);
                } else {
                    $this->error('添加失败！');
                }
            }
        } else {
            if ($id && $id>0) {
                $msg = $d_materiel_checkout_repair->where(array('id' => $id))->find();
                if ($msg['repair_time']) {
                    $msg['repair_time'] = date('Y-m-d H:i',$msg['repair_time']);
                }
                if ($msg['appendix_file']) {
                    $msg['appendix_file'] = unserialize($msg['appendix_file']);
                }
                $this->assign('msg' , $msg);
            } elseif (!$type_id) {
                $this->error('请选择正确路径跳转！');
            }
        }
        $this->display();
    }


    public function ajax_upload_pic(){
        if ($_FILES['imgFile']['error'] != 4) {
            $img_mer_id = sprintf("%09d", $this->house_session['village_id']);
            $rand_num = mt_rand(10, 99) . '/' . substr($img_mer_id, 0, 3) . '/' . substr($img_mer_id, 3, 3) . '/' . substr($img_mer_id, 6, 3);

            $upload_dir = './upload/materiel/' . $rand_num . '/';

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            import('ORG.Net.UploadFile');
            $upload = new UploadFile();
            $upload->maxSize = $this->materiel_size * 1024 * 1024;
            $upload->allowExts = array('jpg', 'jpeg', 'png', 'gif');
            $upload->allowTypes = array('image/png', 'image/jpg', 'image/jpeg', 'image/gif');
            $upload->savePath = $upload_dir;
            $upload->saveRule = 'uniqid';
            if ($upload->upload()) {
                $uploadList = $upload->getUploadFileInfo();
                $title = $rand_num . ',' . $uploadList[0]['savename'];
                $slide_image_class = new slide_image();
                $url = $slide_image_class->get_image_by_path($title , 7);
                $title = '/upload/materiel/' . $rand_num . '/' . $uploadList[0]['savename'];
                exit(json_encode(array('error' => 0, 'url' => $url, 'title' => $title)));
            } else {
                exit(json_encode(array('error' => 1, 'message' => $upload->getErrorMsg())));
            }
        } else {
            exit(json_encode(array('error' => 1, 'message' => '没有选择图片')));
        }
    }

    public function img_info() {
        $id = I('id', '', 'intval');
        $d_materiel_checkout_repair = M('Materiel_checkout_repair');
        $msg = $d_materiel_checkout_repair->where(array('id' => $id))->find();
        if ($msg['repair_time']) {
            $msg['repair_time'] = date('Y-m-d H:i',$msg['repair_time']);
        }
        if ($msg['appendix_file']) {
            $msg['appendix_file'] = unserialize($msg['appendix_file']);
        }
        fdump($msg,'$msg');
        $this->assign('msg' , $msg);
        $this->display();
    }

}