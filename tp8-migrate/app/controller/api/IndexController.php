<?php

namespace app\controller\api;

class IndexController extends ApiController
{
    public function Index()
    {
        dump(class_exists(\app\common\form\FormBuilder::class));
        exit;

    }


}