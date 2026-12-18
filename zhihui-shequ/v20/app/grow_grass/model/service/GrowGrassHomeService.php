<?php


namespace app\grow_grass\model\service;


use app\grow_grass\model\db\GrowGrassArticleLike;

class GrowGrassHomeService
{
    /**
     * @return mixed
     * 分类栏
     */
    public function categoryList()
    {
        $where = [['mc.cat_fid', '=', 0], ['g.is_del', '=', 0], ['g.status', '=', 1]];
        $field = "g.name,g.category_id";
        $order = "g.sort desc";
        $assign = (new GrowGrassCategoryService())->indexCategoryList($where, $field, $order);//分类
        array_unshift($assign, ['name' => '附近', 'category_id' => 0]);
        return $assign;
    }

    /**
     * @param $param
     * @return mixed
     * 首页文章列表
     */
    public function articleList($param)
    {
        $list = (new GrowGrassArticleService())->getArticleByCategoryList($param);
        return $list;
    }

}