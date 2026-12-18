<?php
/**
 * Mall_goodsModel.class.php
 * 商城3.0 商品model
 * Create on 2020/9/30 11:25
 * Created by zhumengqun
 */
class Mall_goodsModel extends Model{
    public function get_list_by_storeid_diypage($param)
    {
        if(empty($param['store_id'])){
            return array('error_code' => true, 'msg' => L_('缺少store_id参数'));
        }
        $where = ['store_id'=>$param['store_id'],'status'=>1,'is_del'=>0];
        if(!empty($param['keyword'])){
            $where['name'] = array('like', '%' . $param['keyword'] . '%');
        }
        $field = 'goods_id,name,update_time';
        $order = 'update_time DESC';
        import('@.ORG.diypage');
        $count = $this->where($where)->count();
        $param['page_size'] = $param['page_size']?$param['page_size']:8;
        $Page = new Page($count, $param['page_size']);
        $list = $this->field($field)->where($where)->order($order)->limit($Page->firstRow . ',' . $Page->listRows)->select();
        if(!empty($list)){
            foreach($list as $key => $val){
                if(in_array($val['goods_id'],explode(',',$param['selectedItems']))){
                    $list[$key]['selected'] = 1;
                }else{
                    $list[$key]['selected'] = 0;
                }
            }
            $list['count'] = $count;
            return array(
                'good_list' => $list,
                'page_bar' => $Page->show()
            );
        }else{
            return [];
        }
    }
    public function getActGoods($gwhere, $gfield)
    {
        $arr = $this->alias('g')
            ->join(C('DB_PREFIX') . 'mall_activity_detail d on d.goods_id=g.goods_id')
            ->field($gfield)
            ->where($gwhere)
            ->find();
        if (!empty($arr)) {
            return $arr;
        } else {
            return [];
        }
    }

    public function getActGoodsCount($gwhere)
    {
        $count = $this->alias('g')
            ->join(C('DB_PREFIX') . 'mall_activity_detail d on d.goods_id=g.goods_id')
            ->field('g.goods_id')
            ->where($gwhere)
            ->count('g.goods_id');
        return $count;
    }

    public function get_list_diypage($param)
    {
        $where = [
            'status' => 1,
            'is_del' => 0
        ];
        if(!empty($param['name'])){
            $where['name'] = array('like', '%' . $param['name'] . '%');
        }
        $field = 'goods_id,name,update_time,store_id,price,describe,image';//old_price,last_time
        $order = 'update_time DESC';
        import('@.ORG.diypage');
        $count = $this->where($where)->count();
        $param['page_size'] = $param['page_size']?$param['page_size']:8;
        $Page = new Page($count, $param['page_size']);
        $list = $this->field($field)->where($where)->order($order)->limit($Page->firstRow . ',' . $Page->listRows)->select();
        if(!empty($list)){
            foreach($list as $key => $val){
                if(in_array($val['goods_id'],explode(',',$param['selectedItems']))){
                    $list[$key]['selected'] = 1;
                }else{
                    $list[$key]['selected'] = 0;
                }
//                $list[$key]['image_url'] = (new goods_image())->get_image_by_path($val['image'])['image'];
            }
            return array(
                'good_list' => $list,
                'page_bar' => $Page->show()
            );
        }else{
            return [];
        }
    }

}