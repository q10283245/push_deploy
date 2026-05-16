import request from "@/api/request";

export function getConfigHeader(params) {
  return request({
    url: "/config/header",
    method: "get",
    params,
  });
}

export function getConfigForm(params) {
  return request({
    url: "/config/form",
    method: "get",
    params,
  });
}

export function getConfigGroupTree(params) {
  return request({
    url: "/config/tree",
    method: "get",
    params,
  });
}

export function getConfigGroupForm(id = 0, params) {
  return request({
    url: `/config/form_info/${id}`,
    method: "get",
    params,
  });
}

export function deleteConfigGroup(id) {
  return request({
    url: `/config/${id}`,
    method: "delete",
  });
}

export function getConfigItemList(params) {
  return request({
    url: "/config_item/index",
    method: "get",
    params,
  });
}

export function getConfigItemForm(id = 0, params) {
  return request({
    url: `/config_item/form/${id}`,
    method: "get",
    params,
  });
}

export function deleteConfigItem(id) {
  return request({
    url: `/config_item/${id}`,
    method: "delete",
  });
}
