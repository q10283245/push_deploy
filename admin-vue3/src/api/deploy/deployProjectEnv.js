import request from "@/api/request";

export function getDeployProjectEnvList(params) {
  return request({
    url: "/DeployProjectEnv",
    method: "get",
    params,
  });
}

export function getDeployProjectEnvInfo(id) {
  return request({
    url: `/DeployProjectEnv/read/${id}`,
    method: "get",
  });
}

export function saveDeployProjectEnv(data) {
  return request({
    url: "/DeployProjectEnv/save",
    method: "post",
    data,
  });
}

export function deleteDeployProjectEnv(id) {
  return request({
    url: `/DeployProjectEnv/del/${id}`,
    method: "get",
  });
}

export function getDeployProjectEnvOptions() {
  return request({
    url: "/DeployProjectEnv/option",
    method: "get",
  });
}
