import request from "@/api/request";

export function getSelfMenus() {
  return request({
    url: "/system/menu/self",
    method: "get",
  });
}

export function getMenuOptions() {
  return request({
    url: "/system/menu/option",
    method: "get",
  });
}

export function saveMenu(data) {
  return request({
    url: "/system/menu/add",
    method: "post",
    data,
  });
}

export function deleteMenu(id) {
  return request({
    url: `/system/menu/del/${id}`,
    method: "get",
  });
}
