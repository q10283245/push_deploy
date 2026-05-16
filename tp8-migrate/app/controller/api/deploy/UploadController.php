<?php

namespace app\controller\api\deploy;

use app\controller\api\ApiController;
use app\Request;
use app\service\deploy\DeployUploadTokenService;

class UploadController extends ApiController
{
    protected $service;

    public function __construct(Request $request)
    {
        parent::__construct($request);
        $this->service = app()->make(DeployUploadTokenService::class);
    }

    public function applyUploadToken()
    {
        try {
            $payload = $this->request->post();
            $ip = (string)$this->request->ip();
            $res = $this->service->applyUploadToken($payload, $ip);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }

    public function uploadPackage()
    {
        try {
            $uploadToken = trim((string)$this->request->post('upload_token', ''));
            $file = $this->request->file('file');
            $ip = (string)$this->request->ip();
            $res = $this->service->uploadPackage($uploadToken, $file, $ip);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }
}
