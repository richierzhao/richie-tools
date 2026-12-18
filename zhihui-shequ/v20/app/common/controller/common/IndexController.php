<?php
/**
 * 公共controller
 * Author: 衡婷妹
 * Date Time: 2020/09/14
 */

namespace app\common\controller\common;
use app\common\controller\CommonBaseController;
use app\common\model\service\CacheSqlService;

class IndexController extends CommonBaseController
{
    /**
     * 清除缓存
     * Author: hengtingmei
     * @return array
     */
    public function cleanCache()
    {
        try {
            (new CacheSqlService())->clearCache();
        } catch (\Exception $e) {
            return api_output_error(1003, $e->getMessage());
        }

        return api_output(0, ['']);
    }


    /**
     * 删除缓存
     * Author: hengtingmei
     * @return array
     */
    public function deleteCache()
    {
        $param = request()->param();
        (new CacheSqlService())->deleteCache($param);
        return api_output(0, ['']);
    }
}
