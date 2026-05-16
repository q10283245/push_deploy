<?php

namespace app\controller\api\deploy;

use app\controller\api\ApiController;
use app\Request;
use app\service\deploy\DeployProjectInitService;

class InitController extends ApiController
{
    protected $service;

    public function __construct(Request $request)
    {
        parent::__construct($request);
        $this->service = app()->make(DeployProjectInitService::class);
    }

    public function registerProjectKey()
    {
        try {
            $payload = $this->request->post();
            $ip = (string)$this->request->ip();
            $res = $this->service->registerProjectKeyByInitToken($payload, $ip);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }
}
