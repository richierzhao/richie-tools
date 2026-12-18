<?php
/**
 * 商家后台菜单
 * Created by subline.
 * Author: hengtingmei
 * Date Time: 2020/5/7 09:01
 */
namespace app\merchant\controller\merchant\system;

use app\merchant\controller\merchant\AuthBaseController;
use app\merchant\model\service\MerchantMenuService;
class MerchantMenuController extends AuthBaseController{
    /**
     * desc: 商家后台菜单
     * return :array
     * Author: hengtingmei
     * Date Time: 2020/5/7 09:23
     */
    
    /**
     * desc: 返回网站菜单信息,用于菜单展示
     * return :array
     */
    public function menuList(){
        
        // 菜单
        $merchantMenuService = new MerchantMenuService();
        $menu = $merchantMenuService->getShowMenuList($this->merchantUser);
        $menu = $merchantMenuService->formartMenuList($menu,$this->merchantUser);
        $returnArr['systemMenu'] = $menu;
        return api_output(0, $returnArr);
    }


}