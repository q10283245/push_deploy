import request from "@/api/request";

export function getDeployProjectKeyList(params) {
  return request({
    url: "/DeployProjectKey",
    method: "get",
    params,
  });
}

export function deleteDeployProjectKey(id) {
  return request({
    url: `/DeployProjectKey/del/${id}`,
    method: "get",
  });
}
