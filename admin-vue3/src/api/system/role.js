import request from "@/api/request";

export function getRoleList() {
  return request({
    url: "/system/role/list",
    method: "get",
  });
}

export function getSelfAndNextRoleList() {
  return request({
    url: "/system/role/getSelfAndNextRoleList",
    method: "get",
  });
}

export function saveRole(data) {
  return request({
    url: "/system/role/add_role",
    method: "post",
    data,
  });
}

export function assignRoleMenus(data) {
  return request({
    url: "/system/role/assign_role",
    method: "post",
    data,
  });
}

export async function getRoleMenuIds(id) {
  const response = await request({
    url: `/system/role/my_list/${id}`,
    method: "get",
  });

  if (Array.isArray(response.data)) {
    response.data = response.data.map((item) => Number(item));
  } else {
    response.data = [];
  }

  return response;
}
