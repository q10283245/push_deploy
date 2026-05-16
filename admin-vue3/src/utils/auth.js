import settings from "@/settings";

export function getToken() {
  return localStorage.getItem(settings.tokenKey) || "";
}

export function setToken(token) {
  localStorage.setItem(settings.tokenKey, token);
}

export function removeToken() {
  localStorage.removeItem(settings.tokenKey);
}
