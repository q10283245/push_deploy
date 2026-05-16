<template>
  <template v-if="hasChildren">
    <el-sub-menu :index="route.path">
      <template #title>
        <span>{{ route.meta?.title || route.name }}</span>
      </template>
      <menu-item
        v-for="child in visibleChildren"
        :key="child.name || `${route.path}-${child.path}`"
        :route="mergeChildPath(route.path, child)"
      />
    </el-sub-menu>
  </template>

  <el-menu-item v-else :index="resolvedPath">
    <span>{{ route.meta?.title || route.name }}</span>
  </el-menu-item>
</template>

<script setup>
import { computed } from "vue";

defineOptions({
  name: "MenuItem",
});

const props = defineProps({
  route: {
    type: Object,
    required: true,
  },
});

const visibleChildren = computed(() =>
  (props.route.children || []).filter((item) => !item.meta?.hidden)
);

const hasChildren = computed(() => visibleChildren.value.length > 0);

const resolvedPath = computed(() =>
  props.route.path.startsWith("/") ? props.route.path : `/${props.route.path}`
);

function mergeChildPath(parentPath, child) {
  const childPath = child.path || "";
  if (childPath.startsWith("/")) {
    return child;
  }

  const normalizedParent = parentPath.endsWith("/") ? parentPath.slice(0, -1) : parentPath;
  return {
    ...child,
    path: `${normalizedParent}/${childPath}`.replace(/\/+/g, "/"),
  };
}
</script>
