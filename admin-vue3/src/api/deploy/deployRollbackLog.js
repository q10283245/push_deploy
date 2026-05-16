import request from "@/api/request";

export function getDeployRollbackLogList(params) {
  return request({
    url: "/DeployRollbackLog",
    method: "get",
    params,
  });
}

export function getDeployRollbackLogInfo(id) {
  return request({
    url: `/DeployRollbackLog/read/${id}`,
    method: "get",
  });
}

export function saveDeployRollbackLog(data) {
  return request({
    url: "/DeployRollbackLog/save",
    method: "post",
    data,
  });
}

export function deleteDeployRollbackLog(id) {
  return request({
    url: `/DeployRollbackLog/del/${id}`,
    method: "get",
  });
}
