import settings from "@/settings";

export function getBaseTitle() {
  return localStorage.getItem("title") || settings.title;
}

export default function getPageTitle(pageTitle = "") {
  const baseTitle = getBaseTitle();
  return pageTitle ? `${pageTitle} - ${baseTitle}` : baseTitle;
}
