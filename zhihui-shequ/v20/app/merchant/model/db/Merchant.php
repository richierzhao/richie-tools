<?php
/**
 * 商家model
 * Created by vscode.
 * Author: hengtingmei
 * Date Time: 2020/5/19 10:38
 */

namespace app\merchant\model\db;
use think\Model;
class Merchant extends Model {
    
    use \app\common\model\db\db_trait\CommonFunc;
    /**
     * 根据merId获取商家绑定用户
     * @param $merId
     * @return array|bool|Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getMerchantUserByMerId($merId) {
        if(empty($merId)) {
            return false;
        }
        
        $where = [
            ['m.mer_id','=', $merId],
            ['u.uid','>', '0'],
        ];
        
        // 表前缀
        $prefix = config('database.connections.mysql.prefix');

        $result = $this ->alias('m')
                ->join($prefix.'user u','u.uid = m.uid')
                ->field('m.mer_id,m.name as mer_name ,m.phone as mer_phone,m.open_money_tempnews,u.uid,u.nickname,u.phone as user_phone,u.openid,m.tianque_mno')
                ->where($where)
                ->find();
        return $result;
    }

    /**
     * 根据merId获取商家
     * @param $merId
     * @return array|bool|Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getMerchantByMerId($merId) {
        if(empty($merId)) {
             return false;
        }
        
        $where = [
            'mer_id' => $merId
        ];

        $this->name = _view($this->name);
        $result = $this->where($where)->find();
        return $result;
    }
    
    /**
     * 根据id更新数据
     * @param $goodsId
     * @param $data
     * @return array|bool|Model|null
     */
    public function updateByGoodsId($goodsId,$data) {
        if(!$id || $data){
            return false;
        }

        $where = [
            'goods_id' => $goodsId
        ];

        $result = $this->where($where)->update($data);
        return $result;
    }

    public function getMerchantByMerIds($merIds)
    {
        if (empty($merIds)) return [];
        $where = [
            ['mer_id', 'in', $merIds]
        ];

        $this->name = _view($this->name);
        return $this->getSome($where);
    }
}