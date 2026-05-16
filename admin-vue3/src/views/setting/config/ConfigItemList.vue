<template>
  <div class="config-page page-fill">
    <div class="page-card toolbar-card">
      <el-form :inline="true" :model="groupQuery">
        <el-form-item label="场景">
          <el-select v-model="groupQuery.scene" clearable style="width: 160px">
            <el-option label="全部" value="" />
            <el-option label="系统配置" value="system" />
          </el-select>
        </el-form-item>
        <el-form-item label="分组标识">
          <el-input
            v-model="groupQuery.group_mark"
            clearable
            placeholder="group_key / 名称"
            style="width: 220px"
          />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" @click="fetchGroupTree">查询</el-button>
          <el-button @click="resetGroupQuery">重置</el-button>
        </el-form-item>
        <el-form-item class="toolbar-right">
          <el-button type="primary" @click="handleAddGroup()">新增分组</el-button>
        </el-form-item>
      </el-form>
    </div>

    <div class="page-card main-card page-fill-body">
      <div class="config-main page-fill-body">
        <div class="left-panel">
          <el-input
            v-model="groupFilter"
            clearable
            placeholder="搜索分类名称"
            class="mb-10"
          />

          <div class="table-area">
            <el-table
              :data="filteredGroupTree"
              row-key="id"
              border
              :indent="28"
              height="100%"
              :tree-props="{ children: 'children' }"
              @row-click="handleGroupClick"
            >
              <el-table-column
                prop="name"
                label="分组名称"
                min-width="150"
              >
                <template #default="{ row }">
                  {{ row.name || row.group_key || row.mark }}
                </template>
              </el-table-column>
              <el-table-column label="状态" width="80" align="center">
                <template #default="{ row }">
                  <el-tag :type="row.status ? 'success' : 'info'">
                    {{ row.status ? "启用" : "禁用" }}
                  </el-tag>
                </template>
              </el-table-column>
              <el-table-column label="操作" width="110" align="center">
                <template #default="{ row }">
                  <el-button link type="primary" @click.stop="handleEditGroup(row)">编辑</el-button>
                  <el-button link type="danger" @click.stop="handleDeleteGroup(row)">删除</el-button>
                </template>
              </el-table-column>
            </el-table>
          </div>
        </div>

        <div class="right-panel">
          <div class="table-header mb-10">
            <div class="table-header-left">
              <span v-if="currentGroup">
                当前分组：
                <strong>{{ currentGroup.name || currentGroup.group_key || currentGroup.mark }}</strong>
              </span>
              <span v-else class="text-muted">请先在左侧选择一个配置分组</span>
            </div>
            <div class="table-header-right">
              <el-input
                v-model="itemQuery.keyword"
                clearable
                placeholder="配置键 / 名称 / 说明"
                style="width: 240px; margin-right: 10px"
              />
              <el-button type="primary" :disabled="!currentGroup" @click="fetchItemList">
                查询
              </el-button>
              <el-button :disabled="!currentGroup" @click="resetItemQuery">重置</el-button>
              <el-button
                type="primary"
                style="margin-left: 14px"
                :disabled="!currentGroup"
                @click="handleAddItem"
              >
                新增配置项
              </el-button>
            </div>
          </div>

          <div class="table-area">
            <el-table v-loading="itemLoading" :data="itemList" border height="100%">
              <el-table-column prop="id" label="ID" width="70" align="center" />
              <el-table-column
                prop="config_key"
                label="配置键名"
                min-width="220"
              >
                <template #default="{ row }">
                  <el-tooltip :content="row.config_key" placement="top" :show-after="120" popper-class="table-tip">
                    <span class="cell-text">{{ row.config_key }}</span>
                  </el-tooltip>
                </template>
              </el-table-column>
              <el-table-column
                prop="title"
                label="配置名称"
                min-width="160"
              >
                <template #default="{ row }">
                  <el-tooltip :content="row.title" placement="top" :show-after="120" popper-class="table-tip">
                    <span class="cell-text">{{ row.title }}</span>
                  </el-tooltip>
                </template>
              </el-table-column>
              <el-table-column label="类型" width="120" align="center">
                <template #default="{ row }">
                  <el-tag>{{ row.form_type }}</el-tag>
                </template>
              </el-table-column>
              <el-table-column
                prop="intro"
                label="说明"
                min-width="220"
              >
                <template #default="{ row }">
                  <el-tooltip :content="row.intro" placement="top" :show-after="120" popper-class="table-tip">
                    <span class="cell-text">{{ row.intro }}</span>
                  </el-tooltip>
                </template>
              </el-table-column>
              <el-table-column prop="sort" label="排序" width="80" align="center" />
              <el-table-column label="状态" width="90" align="center">
                <template #default="{ row }">
                  <el-tag :type="row.status ? 'success' : 'danger'">
                    {{ row.status ? "启用" : "禁用" }}
                  </el-tag>
                </template>
              </el-table-column>
              <el-table-column label="操作" width="110" fixed="right" align="center">
                <template #default="{ row }">
                  <el-button link type="primary" @click="handleEditItem(row)">编辑</el-button>
                  <el-button link type="danger" @click="handleDeleteItem(row)">删除</el-button>
                </template>
              </el-table-column>
            </el-table>
          </div>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { computed, reactive, ref } from "vue";
import { ElMessage, ElMessageBox } from "element-plus";
import {
  deleteConfigGroup,
  deleteConfigItem,
  getConfigGroupForm,
  getConfigGroupTree,
  getConfigItemForm,
  getConfigItemList,
} from "@/api/config";
import modalForm from "@/utils/modal-form";

const groupTree = ref([]);
const groupFilter = ref("");
const currentGroup = ref(null);
const itemLoading = ref(false);
const itemList = ref([]);

const groupQuery = reactive({
  scene: "",
  group_mark: "",
});

const itemQuery = reactive({
  keyword: "",
});

const filteredGroupTree = computed(() => filterTree(groupTree.value, groupFilter.value));

function filterTree(list, keyword) {
  if (!keyword) {
    return list;
  }

  const text = keyword.toLowerCase();
  return (list || [])
    .map((item) => {
      const children = filterTree(item.children || [], keyword);
      const label = String(item.name || item.group_key || item.mark || "").toLowerCase();
      if (label.includes(text) || children.length > 0) {
        return {
          ...item,
          children,
        };
      }
      return null;
    })
    .filter(Boolean);
}

async function fetchGroupTree() {
  const response = await getConfigGroupTree({
    scene: groupQuery.scene,
    group_mark: groupQuery.group_mark,
    keyword: "",
  });
  groupTree.value = response.data?.list || [];
}

function resetGroupQuery() {
  groupQuery.scene = "";
  groupQuery.group_mark = "";
  fetchGroupTree();
}

function handleGroupClick(row) {
  currentGroup.value = row;
  fetchItemList();
}

async function fetchItemList() {
  if (!currentGroup.value) {
    itemList.value = [];
    return;
  }

  itemLoading.value = true;
  try {
    const response = await getConfigItemList({
      group_id: currentGroup.value.id,
      keyword: itemQuery.keyword,
    });
    itemList.value = response.data?.list || [];
  } finally {
    itemLoading.value = false;
  }
}

function resetItemQuery() {
  itemQuery.keyword = "";
  fetchItemList();
}

async function handleAddGroup(parent = null) {
  try {
    await modalForm(getConfigGroupForm(0, {
      parent_id: parent?.id || 0,
    }));
    await fetchGroupTree();
  } catch {}
}

async function handleEditGroup(row) {
  try {
    await modalForm(getConfigGroupForm(row.id));
    await fetchGroupTree();
  } catch {}
}

async function handleDeleteGroup(row) {
  await ElMessageBox.confirm(
    `确认删除分组【${row.name || row.group_key || row.mark}】吗？该分组下配置项也会被删除。`,
    "提示",
    { type: "warning" }
  );

  await deleteConfigGroup(row.id);
  ElMessage.success("删除成功");

  if (currentGroup.value?.id === row.id) {
    currentGroup.value = null;
    itemList.value = [];
  }

  await fetchGroupTree();
}

async function handleAddItem() {
  if (!currentGroup.value) {
    ElMessage.warning("请先在左侧选择一个配置分组");
    return;
  }

  try {
    await modalForm(getConfigItemForm(0, {
      group_id: currentGroup.value.id,
      group_key: currentGroup.value.group_key || "",
    }));
    await fetchItemList();
  } catch {}
}

async function handleEditItem(row) {
  try {
    await modalForm(getConfigItemForm(row.id));
    await fetchItemList();
  } catch {}
}

async function handleDeleteItem(row) {
  await ElMessageBox.confirm(`确认删除配置项【${row.title}】吗？`, "提示", {
    type: "warning",
  });

  await deleteConfigItem(row.id);
  ElMessage.success("删除成功");
  await fetchItemList();
}

fetchGroupTree();
</script>

<style scoped>
.config-page {
  padding: 20px;
  box-sizing: border-box;
  min-height: 0;
}

.cell-text {
  display: block;
  width: 100%;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.toolbar-card {
  margin-bottom: 10px;
  padding: 16px 20px 0;
}

.toolbar-right {
  margin-left: auto;
}

.main-card {
  padding: 14px;
  min-height: 0;
  flex: 1;
}

.config-main {
  display: grid;
  grid-template-columns: 340px minmax(0, 1fr);
  gap: 16px;
  min-height: 0;
  height: 100%;
}

.left-panel {
  display: flex;
  flex-direction: column;
  min-height: 0;
}

.right-panel {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  min-height: 0;
}

.table-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.table-header-right {
  display: flex;
  align-items: center;
}

.text-muted {
  color: #999;
}

.mb-10 {
  margin-bottom: 10px;
}

@media (max-width: 820px) {
  .config-main {
    grid-template-columns: minmax(0, 1fr);
  }

  .left-panel {
    width: 100%;
  }

  .table-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .table-header-right {
    flex-wrap: wrap;
    gap: 8px;
  }
}
</style>
