function marketIndexDisplayName(text) {
  if (typeof text !== "string" || text.indexOf("S&P 500 ETF") !== -1) return text;
  var names = {
    "S&P 500": "SPX",
    "Nasdaq Composite": "Nas Composite",
    "Dow Industrial": "DJI",
    "Dow Transportation": "DJT",
    "FTSE 100": "UK 100",
    "TSX Composite": "Toronto Composite",
    "ASX 200": "Australia 200",
    "Nifty 50": "India 50",
    "Nikkei 225": "Japan 225",
    "Hang Seng": "HSI",
  };
  Object.keys(names).forEach(function (oldName) {
    text = text.replace(oldName, names[oldName]);
  });
  return text;
}
var exchangeName = window.__MARKET_PAGE_CONFIG.exchangeName;
var benchmark = window.__MARKET_PAGE_CONFIG.benchmark;
var benchmarkname = window.__MARKET_PAGE_CONFIG.benchmarkname;
var longMA = window.__MARKET_PAGE_CONFIG.longMA;
var valuationIdx = window.__MARKET_PAGE_CONFIG.valuationIdx;
var ad = window.__MARKET_PAGE_CONFIG.ad;
var short_Margin = window.__MARKET_PAGE_CONFIG.shortMargin;
var data = window.__MARKET_PAGE_CONFIG.data;
var sort = window.__MARKET_PAGE_CONFIG.sort;
var toMap = window.__MARKET_PAGE_CONFIG.toMap;
var showbar = window.__MARKET_PAGE_CONFIG.showbar;
var highlight = window.__MARKET_PAGE_CONFIG.highlight;
var country = window.__MARKET_PAGE_CONFIG.country;
var indexname = window.__MARKET_PAGE_CONFIG.indexname;
var HKlaborSubtitle = "HK Census and Statistics Department";
var HKpropertySubtitle = "HK Rating and Valuation Department";
var tab1loaded = false;
var daydict = {
  1: "01",
  2: "02",
  3: "03",
  4: "04",
  5: "05",
  6: "06",
  7: "07",
  8: "08",
  9: "09",
  A: "10",
  B: "11",
  C: "12",
  D: "13",
  E: "14",
  F: "15",
  G: "16",
  H: "17",
  I: "18",
  J: "19",
  K: "20",
  L: "21",
  M: "22",
  N: "23",
  O: "24",
  P: "25",
  Q: "26",
  R: "27",
  S: "28",
  T: "29",
  U: "30",
  V: "31",
};
var monthdict = {
  b: "01",
  c: "02",
  d: "03",
  e: "04",
  f: "05",
  g: "06",
  h: "07",
  i: "08",
  j: "09",
  k: "10",
  l: "11",
  m: "12",
};
var creditY = -388;
var codeStrSQL = "";
var featuredGridCount = 0;
var chartRenderQueue = [];
var queuedChartIds = new Set();
var renderedChartIds = new Set();
var chartObservers = new Map();
var chartRenderQueueRunning = false;
function yieldToBrowser() {
  return new Promise(function (resolve) {
    var scheduleFrame =
      window.requestAnimationFrame ||
      function (callback) {
        return window.setTimeout(callback, 16);
      };
    scheduleFrame(function () {
      window.setTimeout(resolve, 0);
    });
  });
}
function stopObservingChart(containerId) {
  var observer = chartObservers.get(containerId);
  if (observer) {
    observer.disconnect();
    chartObservers.delete(containerId);
  }
}
function markChartRenderFailed(containerId, error) {
  var container = document.getElementById(containerId);
  if (container) container.setAttribute("data-chart-render-error", "true");
  if (window.console && console.error) console.error("Failed to render " + containerId, error);
}
function enqueueChartRender(containerId, renderChart) {
  if (renderedChartIds.has(containerId) || queuedChartIds.has(containerId)) return;
  stopObservingChart(containerId);
  queuedChartIds.add(containerId);
  chartRenderQueue.push({ containerId: containerId, renderChart: renderChart });
  runChartRenderQueue();
}
async function runChartRenderQueue() {
  if (chartRenderQueueRunning) return;
  chartRenderQueueRunning = true;
  while (chartRenderQueue.length > 0) {
    var task = chartRenderQueue.shift();
    queuedChartIds.delete(task.containerId);
    if (renderedChartIds.has(task.containerId)) continue;
    await yieldToBrowser();
    try {
      await task.renderChart();
      renderedChartIds.add(task.containerId);
    } catch (error) {
      markChartRenderFailed(task.containerId, error);
    }
  }
  chartRenderQueueRunning = false;
}
function lazyRenderChart(containerId, renderChart, rootMargin) {
  var container = document.getElementById(containerId);
  if (
    !container ||
    renderedChartIds.has(containerId) ||
    queuedChartIds.has(containerId) ||
    chartObservers.has(containerId)
  )
    return;
  if (!("IntersectionObserver" in window)) {
    enqueueChartRender(containerId, renderChart);
    return;
  }
  var observer = new IntersectionObserver(
    function (entries) {
      for (var i = 0; i < entries.length; i++) {
        if (entries[i].isIntersecting) {
          enqueueChartRender(containerId, renderChart);
          break;
        }
      }
    },
    { root: null, rootMargin: rootMargin || "800px 0px", threshold: 0.01 },
  );
  chartObservers.set(containerId, observer);
  observer.observe(container);
}
const minGridNum = 3;
var marketFeaturedPostsLoaded = false;
function loadMarketFeaturedPosts() {
  if (!featuredGrid || !marketCriticalRequests.featuredPosts || marketFeaturedPostsLoaded) return;
  marketFeaturedPostsLoaded = true;
  marketCriticalRequests.featuredPosts.done(function (result) {
    if (result == "") {
      document.getElementById("featuredpost").style.display = "none";
    }
    var localcount = 0;
    const width = window.innerWidth;
    var jsonObject = result.split(/\r?\n|\r/);
    for (var i = 0; i < jsonObject.length; i++) {
      var fields = jsonObject[i].split("@");
      if (fields.length == 7) {
        var html = "";
        var htmltitle = "";
        if (fields[3] != "") {
          var parts = fields[3].split("-");
          var featured_date_diff =
            Date.now() - new Date(parseInt(parts[0]), parseInt(parts[1]) - 1, parseInt(parts[2])).getTime();
          if (featured_date_diff < 2592e6) {
            featuredGridCount++;
            if (fields[4] == "" && fields[5] == "" && fields[6] == "") {
              htmltitle = '<a href="/blog/' + fields[1] + '">' + fields[0] + "</a>";
            } else if (fields[4] == "" && fields[5] != "" && fields[6] == "") {
              html +=
                '<a href="/blog/' +
                fields[1] +
                '"><img src="https://' +
                fields[5] +
                '" style="width: 100%;height: 100%" /></a>';
              htmltitle = '<a href="/blog/' + fields[1] + '">' + fields[0] + "</a>";
            } else if (fields[4] != "" && fields[5] == "" && fields[6] == "") {
              htmltitle = '<a href="/blog/' + fields[1] + '">' + fields[0] + "</a>";
            } else if (fields[4] != "" && fields[5] != "" && fields[6] == "") {
              html +=
                '<a href="/blog/' +
                fields[1] +
                '"><img src="https://' +
                fields[5] +
                '" style="width: 100%;height: 100%" /></a>';
              htmltitle = '<a href="/blog/' + fields[1] + '">' + fields[0] + "</a>";
            } else if (fields[4] != "" && fields[5] == "" && fields[6] != "") {
              document.getElementById("featuredpostcontainer" + (i + 1)).innerHTML =
                '<div id="featured-video-container' + (i + 1) + '" style="text-align:left"></div>';
              embedVideo(fields[6], "featured-video-container" + (i + 1));
              htmltitle = '<a href="/blog/' + fields[1] + '">' + fields[0] + "</a>";
              document.getElementById("featuredposttitle" + (i + 1)).style.paddingTop = "4px";
            } else if (fields[4] == "" && fields[5] == "" && fields[6] != "") {
              document.getElementById("featuredpostcontainer" + (i + 1)).innerHTML =
                '<div id="featured-video-container' + (i + 1) + '" style="text-align:left"></div>';
              embedVideo(fields[6], "featured-video-container" + (i + 1));
              htmltitle = '<a href="/blog/' + fields[1] + '">' + fields[0] + "</a>";
              document.getElementById("featuredposttitle" + (i + 1)).style.paddingTop = "4px";
            }
          }
        }
        document.getElementById("featuredpostcontainer" + (i + 1)).innerHTML += html;
        document.getElementById("featuredposttitle" + (i + 1)).innerHTML = htmltitle;
        if ((width >= 768 && i > 0) || i == 0) {
          document.getElementById("blogGridItem" + (i + 1)).style.display = "";
          localcount++;
        }
        if (i == 0) {
          document.getElementById("featuredpost").style.display = "";
          document.getElementById("indicatorCard").style.marginTop = "0px";
        }
      }
    }
    document.getElementById("blogGrid").style.columnCount =
      localcount < minGridNum && window.innerWidth >= 768 ? minGridNum : localcount;
  });
}
function embedVideo(
  videoId,
  videoContainer,
  title = "",
  description = "",
  videoDetails = "",
  videoTitle = "",
  videoDescription = "",
) {
  const iframe = document.createElement("iframe");
  iframe.src = `https://www.youtube.com/embed/${videoId}`;
  iframe.allow = "accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture";
  iframe.allowFullscreen = true;
  iframe.style.width = "100%";
  if (videoTitle != "") {
    document.getElementById(videoTitle).textContent = title;
  }
  if (videoDescription != "") {
    document.getElementById(videoDescription).innerHTML = description;
  }
  document.getElementById(videoContainer).appendChild(iframe);
}
function updateColumns() {
  const grid = document.getElementById("blogGrid");
  if (!grid) return;
  const width = window.innerWidth;
  if (width < 768 && featuredGridCount > 0) {
    document.getElementById("blogGridItem2").style.display = "none";
    document.getElementById("blogGridItem3").style.display = "none";
    document.getElementById("blogGridItem4").style.display = "none";
    document.getElementById("blogGridItem5").style.display = "none";
    grid.style.columnCount = 1;
  } else {
    for (var i = 0; i < featuredGridCount; i++) {
      document.getElementById("blogGridItem" + (i + 1)).style.display = "";
    }
    grid.style.columnCount = featuredGridCount < minGridNum ? minGridNum : featuredGridCount;
  }
}
var featuredHoldersSyncing = false;
function getFeaturedPostParts(item) {
  return {
    container: item.querySelector('[id^="featuredpostcontainer"]'),
    title: item.querySelector('[id^="featuredposttitle"]'),
  };
}
function hasFeaturedPostContent(item) {
  var parts = getFeaturedPostParts(item);
  return Boolean(
    (parts.container && parts.container.innerHTML.trim() !== "") ||
      (parts.title && parts.title.innerHTML.trim() !== ""),
  );
}
function moveFeaturedPostContent(source, target) {
  var sourceParts = getFeaturedPostParts(source);
  var targetParts = getFeaturedPostParts(target);
  if (!sourceParts.container || !sourceParts.title || !targetParts.container || !targetParts.title) return;

  while (sourceParts.container.firstChild) {
    targetParts.container.appendChild(sourceParts.container.firstChild);
  }
  while (sourceParts.title.firstChild) {
    targetParts.title.appendChild(sourceParts.title.firstChild);
  }
  if (targetParts.title.style.cssText !== sourceParts.title.style.cssText) {
    targetParts.title.style.cssText = sourceParts.title.style.cssText;
  }
}
function syncFeaturedHolders() {
  if (featuredHoldersSyncing) return;
  featuredHoldersSyncing = true;

  var grid = document.getElementById("blogGrid");
  if (!grid) {
    featuredHoldersSyncing = false;
    return;
  }

  var items = Array.prototype.slice.call(grid.querySelectorAll(".masonry-item"));
  var populatedItems = items.filter(hasFeaturedPostContent);

  // Compact populated cards so skipped response rows cannot leave empty cards
  // between real posts.
  populatedItems.forEach(function (source, index) {
    var target = items[index];
    if (source !== target) moveFeaturedPostContent(source, target);
  });

  var populatedCount = populatedItems.length;
  items.forEach(function (item, index) {
    var populated = index < populatedCount && hasFeaturedPostContent(item);
    if (populated) {
      if (item.style.pointerEvents !== "") item.style.pointerEvents = "";
    } else {
      if (item.style.display !== "none") item.style.display = "none";
      if (item.style.pointerEvents !== "none") item.style.pointerEvents = "none";
      if (item.style.transform !== "") item.style.transform = "";
    }
  });

  featuredGridCount = populatedCount;
  var columnCount = window.innerWidth < 768 ? (populatedCount > 0 ? 1 : 0) : Math.max(minGridNum, populatedCount);
  if (String(grid.style.columnCount) !== String(columnCount)) grid.style.columnCount = columnCount;

  var featuredPost = document.getElementById("featuredpost");
  if (featuredPost) {
    var featuredPostDisplay = populatedCount > 0 ? "" : "none";
    if (featuredPost.style.display !== featuredPostDisplay) featuredPost.style.display = featuredPostDisplay;
  }
  if (populatedCount > 0) {
    var indicatorCard = document.getElementById("indicatorCard");
    if (indicatorCard && indicatorCard.style.marginTop !== "0px") indicatorCard.style.marginTop = "0px";
  }
  featuredHoldersSyncing = false;
}
var featuredGrid = document.getElementById("blogGrid");
if (featuredGrid) {
  updateColumns();
  window.addEventListener("resize", updateColumns);
  if (window.MutationObserver) {
    var featuredHoldersObserver = new MutationObserver(syncFeaturedHolders);
    featuredHoldersObserver.observe(featuredGrid, {
      childList: true,
      subtree: true,
      attributes: true,
      attributeFilter: ["style"],
    });
  }
  syncFeaturedHolders();
  window.addEventListener("resize", syncFeaturedHolders);
}
window.addEventListener("popstate", function () {
  if (marketPreview) return;
  const params = new URLSearchParams(window.location.search);
  const tab = params.get("tab") || "1";
  $('.nav-tabs a[href="#tab-' + tab + '"]').tab("show");
});
$(".nav-tabs a").on("shown.bs.tab", function (e) {
  e.preventDefault();
  const tabId = e.target.hash.replace("#tab-", "");
  const url = new URL(window.location);
  url.searchParams.set("tab", tabId);
  url.hash = "";
  history.replaceState(null, "", url.toString());
  $(e.target).tab("show");
});
var marketPreview = !!document.querySelector("main.indicator-preview");
var initialTab = new URL(window.location).searchParams.get("tab");
if (marketPreview || (window.location.hash == "" && (!initialTab || initialTab == 1))) {
  tab1();
  tab1loaded = true;
} else {
  yieldToBrowser().then(loadMarketFeaturedPosts);
}
function tab1() {
  if (exchangeName == "Hong Kong" || exchangeName == "Shanghai" || exchangeName == "Shenzhen") {
    document.querySelectorAll(".longperiod").forEach(function (el) {
      el.textContent = 250;
    });
  }
  var dict = new Object();
  document.getElementById("failedtable").style.display = "none";
  $("#loader-icon").show();
  $("#loader-tip").show();
  marketCriticalRequests.marketData
    .done(function (result) {
      var jsonObject = result.split(/\r?\n|\r/);
      for (var i = 0; i < jsonObject.length; i++) {
        if ((jsonObject[i].match(/,/g) || []).length == 1) jsonObject[i] = "," + jsonObject[i];
        var row = jsonObject[i].split(",");
        if (i == 0) {
          row[1] = "20" + row[1].substring(0, row[1].length - 1) + daydict[row[1].substring(row[1].length - 1)];
        } else if (row.length == 3) {
          if (row[1].length == 1)
            row[1] =
              previousDate.substring(0, 7) +
              row[1].substring(0, row[1].length - 1) +
              daydict[row[1].substring(row[1].length - 1)];
          else if (row[1].length == 3)
            row[1] =
              previousDate.substring(0, 5) +
              row[1].substring(0, row[1].length - 1) +
              daydict[row[1].substring(row[1].length - 1)];
          else if (row[1].length == 5)
            row[1] = "20" + row[1].substring(0, row[1].length - 1) + daydict[row[1].substring(row[1].length - 1)];
          row[1] = row[1].replace("-", "");
        }
        if (row.length == 3) {
          if (row[0] != "") previousName = row[0];
          else row[0] = previousName;
          if (row[0] == "1") row[0] = "3>18";
          else if (row[0] == "2") row[0] = "10>50";
          else if (row[0] == "3") row[0] = "50>200";
          else if (row[0] == "4") row[0] = "50>250";
          else if (row[0] == "5") row[0] = ">20";
          else if (row[0] == "6") row[0] = ">50";
          else if (row[0] == "7") row[0] = ">200";
          else if (row[0] == "8") row[0] = ">250";
          else if (row[0] == "9") row[0] = "14d<30";
          else if (row[0] == "A") row[0] = "14d>50";
          else if (row[0] == "B") row[0] = "14d>70";
          else if (row[0] == "C") row[0] = "14w<30";
          else if (row[0] == "D") row[0] = "14w>50";
          else if (row[0] == "E") row[0] = "14w>70";
          else if (row[0] == "F") row[0] = "250HL";
          else if (row[0] == "G") row[0] = "Osc";
          else if (row[0] == "H") row[0] = "XIC.TO";
          else if (row[0] == "I") row[0] = "STW.AX";
          else if (row[0] == "J") row[0] = "ISF.L";
          else if (row[0] == "K") row[0] = "2800.HK";
          else if (row[0] == "L") row[0] = "159903.SZ";
          else if (row[0] == "M") row[0] = "510500.SH";
          else if (row[0] == "N") row[0] = "SPY";
          else if (row[0] == "O") row[0] = "QQQ";
          else if (row[0] == "0") row[0] = "1306.T";
          else if (row[0] == "#") row[0] = "NIFTYIETF.N";
          if (row[0] != "MD" && row[0] != "Sum" && row[0] != benchmark) row[2] /= 10;
          else row[2] /= 1;
          row[1] = row[1].substr(0, 4) + "-" + row[1].substr(4, 2) + "-" + row[1].substr(6, 2);
          var previousDate = row[1];
          if (dict[row[0]]) {
            dict[row[0]].push([new Date(row[1]).getTime(), row[0] == benchmark ? row[2] : rounding(row[2], 10)]);
          } else {
            dict[row[0]] = [[new Date(row[1]).getTime(), row[0] == benchmark ? row[2] : rounding(row[2], 10)]];
          }
        }
      }
      if (dict["Osc"])
        for (var i = 0; i < dict["Osc"].length; i++) {
          if (dict["SumIdx"]) {
            dict["SumIdx"].push([dict["Osc"][i][0], rounding(dict["Osc"][i][1] + dict["SumIdx"][i - 1][1], 100)]);
          } else {
            dict["SumIdx"] = [[dict["Osc"][i][0], dict["Osc"][i][1]]];
          }
        }
      var browserwidth = document.documentElement.clientWidth || document.body.clientWidth || window.innerWidth;
      var rangeselector = 0;
      var creditYoffset = 19;
      if (browserwidth > 576) {
        rangeselector = 2;
        creditYoffset = 0;
      }
      highstock(
        "chartcontainerA1",
        dict,
        [benchmark, "3>18", "10>50", "50>" + longMA, "Hindenburg"],
        "MAˢʰᵒʳᵗ > MAˡᵒⁿᵍ Market Breadth (Daily)",
        exchangeName,
        benchmarkname,
        "% of stocks MAˢʰᵒʳᵗ above MAˡᵒⁿᵍ",
        0,
        100,
        "day",
        rangeselector,
        "line",
        1,
        creditY + creditYoffset,
        50,
      );
      renderedChartIds.add("chartcontainerA1");
      if (marketPreview) return;
      yieldToBrowser().then(loadMarketFeaturedPosts);
      lazyRenderChart("chartcontainerA2", function () {
        highstock(
          "chartcontainerA2",
          dict,
          [benchmark, ">20", ">50", ">" + longMA],
          "Close > MA Market Breadth (Daily)",
          exchangeName,
          benchmarkname,
          "% of stocks Close above MA",
          0,
          100,
          "day",
          rangeselector,
          "line",
          1,
          creditY + creditYoffset,
          50,
        );
      });
      lazyRenderChart("chartcontainerA3", function () {
        highstock(
          "chartcontainerA3",
          dict,
          [benchmark, "14w>50", "14w<30", "14w>70"],
          "RSI Market Breadth (Weekly)",
          exchangeName,
          benchmarkname,
          "% of stocks 14-Week RSI",
          0,
          100,
          "week",
          rangeselector == 2 ? 5 : 4,
          "line",
          1,
          creditY,
          50,
        );
      });
      lazyRenderChart("chartcontainerA4", function () {
        highstock(
          "chartcontainerA4",
          dict,
          [benchmark, "14d>50", "14d<30", "14d>70"],
          "RSI Market Breadth (Daily)",
          exchangeName,
          benchmarkname,
          "% of stocks 14-Day RSI",
          0,
          100,
          "day",
          rangeselector,
          "line",
          1,
          creditY,
          50,
        );
      });
      lazyRenderChart("chartcontainerA5", function () {
        highstock(
          "chartcontainerA5",
          dict,
          [benchmark, "250HL"],
          "250-Day High minus Low Market Breadth (Daily)",
          exchangeName,
          benchmarkname,
          "% of stocks at 250-Day High minus % of stocks at 250-Day Low",
          null,
          null,
          "day",
          rangeselector == 2 ? 3 : 2,
          "line",
          1,
          creditY + creditYoffset,
          0,
        );
      });
      lazyRenderChart("chartcontainerA6", function () {
        highstock(
          "chartcontainerA6",
          dict,
          [benchmark, "Osc"],
          "McClellan Oscillator (Daily)",
          exchangeName,
          benchmarkname,
          "McClellan Oscillator",
          null,
          null,
          "day",
          rangeselector,
          "line",
          1,
          creditY,
          0,
        );
      });
      lazyRenderChart("chartcontainerA7", function () {
        highstock(
          "chartcontainerA7",
          dict,
          [benchmark, "SumIdx"],
          "McClellan Summation Index (Daily)",
          exchangeName,
          benchmarkname,
          "McClellan Summation Index",
          null,
          null,
          "day",
          rangeselector == 2 ? 4 : 3,
          "line",
          1,
          creditY + creditYoffset,
          0,
        );
      });
      lazyRenderChart("chartcontainerA8", function () {
        return $.ajax({
          url: "db_market_trendgauge_get.php?data=" + data,
          success: function (result) {
            var jsonObject = result.split(/\r?\n|\r/);
            var browserwidth = document.documentElement.clientWidth || document.body.clientWidth || window.innerWidth;
            var fontsize = "10px";
            if (browserwidth <= 480) fontsize = "9.2px";
            if (jsonObject.length == 3)
              trendgauge(
                "chartcontainerA8",
                parseFloat(jsonObject[0]),
                parseFloat(jsonObject[1]),
                exchangeName,
                "#",
                fontsize,
                undefined,
                benchmarkname,
              );
            else trendgauge("chartcontainerA8", -1, -1, exchangeName, "#", fontsize, undefined, benchmarkname);
          },
        });
      });
    })
    .fail(function (error) {
      document.getElementById("failedtable").style.visibility = "visible";
      document.getElementById("failedcell").textContent = "Failed to load. Please refresh the page.";
    })
    .always(function () {
      $("#loader-icon").hide();
      $("#loader-tip").hide();
    });
}
var tab2loaded = false,
  tab3loaded = false,
  tab4loaded = false,
  tab5loaded = false,
  tab6loaded = false,
  tab7loaded = false,
  tab8loaded = false,
  tab9loaded = false,
  tab10loaded = false,
  tab11loaded = false,
  tab12loaded = false,
  tab13loaded = false,
  tab14loaded = false;
$(function () {
  openTabHash();
  window.addEventListener("hashchange", openTabHash, false);
});
var marketOptionalTabWaiting = false;
function openTabHash() {
  if (marketPreview) return;
  console.log("openTabHash");
  const urlNew = new URL(window.location);
  const params = urlNew.searchParams;
  let tab = params.get("tab");
  var hashTabMatch = window.location.hash.match(/^#tab-(\d+)$/);
  var requestedTab = tab || (hashTabMatch ? hashTabMatch[1] : "1");
  var optionalLibraryTabs = ["3", "5", "9", "10", "11", "12", "13", "14"];
  if (optionalLibraryTabs.indexOf(requestedTab) !== -1 && !areMarketTabLibrariesLoaded(requestedTab)) {
    if (marketOptionalTabWaiting) return;
    marketOptionalTabWaiting = true;
    ensureMarketTabLibraries(requestedTab)
      .then(function () {
        marketOptionalTabWaiting = false;
        openTabHash();
      })
      .catch(function (error) {
        marketOptionalTabWaiting = false;
        if (window.console && console.error) console.error("Failed to load optional market libraries.", error);
      });
    return;
  }
  var url = document.location.toString();
  if (url.match("#")) {
    $('.nav-tabs a[href="#' + url.split("#")[1] + '"]').tab("show");
  } else if (tab) {
    $('.nav-tabs a[href="#tab-' + tab + '"]').tab("show");
  }
  tab = new URL(window.location).searchParams.get("tab");
  var chartcontainer;
  var activeTab = this.hash;
  if (window.location.hash == "#tab-1" || tab == "1") {
    chartcontainer = "chartcontainerA1";
    tab1loaded = true;
  } else if (window.location.hash == "#tab-2" || tab == "2") {
    if (
      benchmark != "2800.HK" &&
      benchmark != "159903.SZ" &&
      benchmark != "510500.SH" &&
      benchmark != "SPY" &&
      benchmark != "QQQ"
    )
      window.location.hash = "#tab-1";
    else {
      chartcontainer = "chartcontainerB1";
      tab2loaded = true;
    }
  } else if (window.location.hash == "#tab-3" || tab == "3") {
    chartcontainer = "chartcontainerC1";
    tab3loaded = true;
  } else if (window.location.hash == "#tab-4" || tab == "4") {
    chartcontainer = "chartcontainerD1";
    tab4loaded = true;
  } else if (window.location.hash == "#tab-5" || tab == "5") {
    chartcontainer = "chartcontainerE1";
    tab5loaded = true;
  } else if (window.location.hash == "#tab-6" || tab == "6") {
    if (benchmark != "2800.HK") window.location.hash = "#tab-1";
    else {
      chartcontainer = "chartcontainerF1";
      tab6loaded = true;
    }
  } else if (window.location.hash == "#tab-7" || tab == "7") {
    if (benchmark != "2800.HK") window.location.hash = "#tab-1";
    else {
      chartcontainer = "chartcontainerG1";
      tab7loaded = true;
    }
  } else if (window.location.hash == "#tab-8" || tab == "8") {
    if (benchmark != "SPY" && benchmark != "510500.SH") window.location.hash = "#tab-1";
    else {
      chartcontainer = "chartcontainerH1";
      tab8loaded = true;
    }
  } else if (window.location.hash == "#tab-9" || tab == "9") {
    if (benchmark != "SPY") window.location.hash = "#tab-1";
    else {
      chartcontainer = "chartcontainerI1";
      tab9loaded = true;
    }
  } else if (window.location.hash == "#tab-10" || tab == "10") {
    if (benchmark != "2800.HK") window.location.hash = "#tab-1";
    else {
      chartcontainer = "chartcontainerJ1";
      tab10loaded = true;
    }
  } else if (window.location.hash == "#tab-11" || tab == "11") {
    if (benchmark != "SPY") window.location.hash = "#tab-1";
    else {
      chartcontainer = "chartcontainerK1";
      tab11loaded = true;
    }
  } else if (window.location.hash == "#tab-12" || tab == "12") {
    chartcontainer = "chartcontainerC2";
    tab12loaded = true;
  } else if (window.location.hash == "#tab-13" || tab == "13") {
    chartcontainer = "chartcontainerC3";
    tab13loaded = true;
  } else if (window.location.hash == "#tab-14" || tab == "14") {
    chartcontainer = "chartcontainerC4";
    tab14loaded = true;
  } else if (window.location.hash != "") window.location.hash = "#tab-1";
  if (typeof chartcontainer != "undefined") {
    if (chartcontainer == "chartcontainerA1") {
      tab1();
    } else if (chartcontainer == "chartcontainerB1") {
      var dict = new Object();
      $.ajax({
        url: "db_market_get.php?data=" + short_Margin,
        success: function (result) {
          var MDM = "Margin Debt Monthly $ (bil)";
          var MDQ = "Margin Debt Quarterly Avg $ (bil)";
          var MDY = "Margin Debt Yearly Avg $ (bil)";
          var jsonObject = result.split(/\r?\n|\r/);
          for (var i = 0; i < jsonObject.length; i++) {
            if ((jsonObject[i].match(/,/g) || []).length == 1) jsonObject[i] = "," + jsonObject[i];
            var row = jsonObject[i].split(",");
            if (i == 0) {
              if (parseInt(row[1].substring(0, 2)) >= 90)
                row[1] = "19" + row[1].substring(0, row[1].length - 1) + daydict[row[1].substring(row[1].length - 1)];
              else
                row[1] = "20" + row[1].substring(0, row[1].length - 1) + daydict[row[1].substring(row[1].length - 1)];
            } else if (row.length == 3) {
              if (row[1].length == 1)
                row[1] =
                  previousDate.substring(0, 7) +
                  row[1].substring(0, row[1].length - 1) +
                  daydict[row[1].substring(row[1].length - 1)];
              else if (row[1].length == 3)
                row[1] =
                  previousDate.substring(0, 5) +
                  row[1].substring(0, row[1].length - 1) +
                  daydict[row[1].substring(row[1].length - 1)];
              else if (row[1].length == 5) {
                if (parseInt(row[1].substring(0, 2)) >= 90)
                  row[1] = "19" + row[1].substring(0, row[1].length - 1) + daydict[row[1].substring(row[1].length - 1)];
                else
                  row[1] = "20" + row[1].substring(0, row[1].length - 1) + daydict[row[1].substring(row[1].length - 1)];
              }
              row[1] = row[1].replace("-", "");
            }
            if (row.length == 3) {
              if (row[0] != "") previousName = row[0];
              else row[0] = previousName;
              if (row[0] == "H") row[0] = "XIC.TO";
              else if (row[0] == "I") row[0] = "STW.AX";
              else if (row[0] == "J") row[0] = "ISF.L";
              else if (row[0] == "K") row[0] = "2800.HK";
              else if (row[0] == "L") row[0] = "159903.SZ";
              else if (row[0] == "M") row[0] = "510500.SH";
              else if (row[0] == "N") row[0] = "SPY";
              else if (row[0] == "O") row[0] = "QQQ";
              else if (row[0] == "0") row[0] = "1306.T";
              else if (row[0] == "#") row[0] = "NIFTYIETF.N";
              if (row[0] == "ZM" || row[0] == "HM") row[0] = "Margin Debt $ (bil CNY)";
              else if (row[0] == "ZS" || row[0] == "HS") row[0] = "Short Selling $ (bil CNY)";
              if (row[0] == "m") {
                row[0] = MDM;
                row[2] /= 1;
              } else if (row[0] == "Q") {
                row[0] = MDQ;
                row[2] /= 1;
              } else if (row[0] == "Y") {
                row[0] = MDY;
                row[2] /= 1;
              } else if (row[0] == "X") {
                row[0] = "HKexShortSelling";
                row[2] /= 10;
              } else if (row[0] != benchmark) row[2] = rounding(row[2] / 100, 100);
              else row[2] /= 1;
              row[1] = row[1].substr(0, 4) + "-" + row[1].substr(4, 2) + "-" + row[1].substr(6, 2);
              var previousDate = row[1];
              if (dict[row[0]]) {
                dict[row[0]].push([new Date(row[1]).getTime(), row[2]]);
              } else {
                dict[row[0]] = [[new Date(row[1]).getTime(), row[2]]];
              }
            }
          }
          var browserwidth = document.documentElement.clientWidth || document.body.clientWidth || window.innerWidth;
          var rangeselector = 0;
          if (browserwidth > 576) rangeselector = 2;
          if (benchmark == "159903.SZ" || benchmark == "510500.SH") {
            highstock(
              "chartcontainerB1",
              dict,
              [benchmark, "Margin Debt $ (bil CNY)"],
              "Margin Debt Amount (Daily)",
              exchangeName,
              benchmarkname,
              "Margin Debt $ (bil CNY)",
              null,
              null,
              "day",
              rangeselector,
              "line",
              1,
              creditY,
              NaN,
            );
            highstock(
              "chartcontainerB2",
              dict,
              [benchmark, "Short Selling $ (bil CNY)"],
              "Short Selling Amount (Daily)",
              exchangeName,
              benchmarkname,
              "Short Selling $ (bil CNY)",
              null,
              null,
              "day",
              rangeselector,
              "line",
              1,
              creditY,
              NaN,
            );
          } else if (benchmark == "2800.HK") {
            if (dict["HKexShortSelling"]) {
              var smaArray = [];
              var sum = 0;
              var mRange = 5;
              for (var j = 0; j < mRange; j++) {
                sum += dict["HKexShortSelling"][j][1];
              }
              smaArray.push([dict["HKexShortSelling"][mRange - 1][0], sum / mRange]);
              for (var i = mRange; i < dict["HKexShortSelling"].length; i++) {
                var last = smaArray[smaArray.length - 1];
                smaArray.push([
                  dict["HKexShortSelling"][i][0],
                  rounding(
                    (last[1] * mRange - dict["HKexShortSelling"][i - mRange][1] + dict["HKexShortSelling"][i][1]) /
                      mRange,
                    10,
                  ),
                ]);
              }
              dict["Short Selling % MA5"] = smaArray;
            }
            highstock(
              "chartcontainerB1",
              dict,
              [benchmark, "HKexShortSelling", "Short Selling % MA5"],
              "Short Selling Ratio (Daily)",
              exchangeName,
              benchmarkname,
              "Short Selling %",
              5,
              null,
              "day",
              rangeselector,
              "column",
              0.35,
              creditY,
              NaN,
            );
          } else if (benchmark == "SPY" || benchmark == "QQQ") {
            highstock(
              "chartcontainerB1",
              dict,
              [benchmark, MDM, MDQ, MDY],
              "Margin Debt (Monthly)",
              "FINRA",
              benchmarkname,
              "Margin Debt $ (bil)",
              null,
              null,
              "month",
              6,
              "line",
              1,
              creditY,
              NaN,
            );
            var TAcommentTXT = ['<table style="width:100%; line-height: 1">'];
            var TAcommentHTMLup =
              '<tr><td style="width:10px;"><font size="5"><i class="fas fa-smile-beam" style="color:#80bf0c"></i></font> </td><td>{0}</td></tr>';
            var TAcommentHTMLdown =
              '<tr><td style="width:10px;"><font size="5"><i class="fas fa-frown-open" style="color:#ff7070"></i></font> </td><td>{0}</td></tr>';
            var TAcommentHTMLsideway =
              '<tr><td style="width:10px;"><font size="5"><i class="fas fa-meh" style="color:darkgrey"></i></font> </td><td>{0}</td></tr>';
            var TAcommentHTMLup1st =
              '<tr><td rowspan="5" style="text-align:left; vertical-align: top; padding:10px 20px 0 10px; white-space:nowrap; width:55px"><b>Analysis:</b></td><td style="width:10px;"><font size="5"><i class="fas fa-smile-beam" style="color:#80bf0c"></i></font> </td><td>{0}</td></tr>';
            var TAcommentHTMLdown1st =
              '<tr><td rowspan="5" style="text-align:left; vertical-align: top; padding:10px 20px 0 10px; white-space:nowrap; width:55px"><b>Analysis:</b></td><td style="width:10px;"><font size="5"><i class="fas fa-frown-open" style="color:#ff7070"></i></font> </td><td>{0}</td></tr>';
            var TAcommentHTMLsideway1st =
              '<tr><td rowspan="5" style="text-align:left; vertical-align: top; padding:10px 20px 0 10px; white-space:nowrap; width:55px"><b>Analysis:</b></td><td style="width:10px;"><font size="5"><i class="fas fa-meh" style="color:darkgrey"></i></font> </td><td>{0}</td></tr>';
            var tmp = 0;
            var comment = "";
            if (dict[MDY].length > 1 && dict[MDQ].length > 1) {
              if (
                dict[MDY][dict[MDY].length - 1][1] > dict[MDQ][dict[MDQ].length - 1][1] &&
                dict[MDY][dict[MDY].length - 2][1] < dict[MDQ][dict[MDQ].length - 2][1]
              ) {
                tmp += 6;
                comment += "Margin Debt Quarterly Avg crossed below Yearly Avg";
              } else if (
                dict[MDY][dict[MDY].length - 1][1] < dict[MDQ][dict[MDQ].length - 1][1] &&
                dict[MDY][dict[MDY].length - 2][1] > dict[MDQ][dict[MDQ].length - 2][1]
              ) {
                tmp++;
                comment += "Margin Debt Quarterly Avg crossed above Yearly Avg";
              } else if (dict[MDY][dict[MDY].length - 1][1] > dict[MDQ][dict[MDQ].length - 1][1]) {
                tmp += 6;
                comment += "Margin Debt Quarterly Avg is below Yearly Avg";
              } else if (dict[MDY][dict[MDY].length - 1][1] < dict[MDQ][dict[MDQ].length - 1][1]) {
                tmp++;
                comment += "Margin Debt Quarterly Avg is above Yearly Avg";
              }
            }
            if (comment != "") {
              if (tmp == 1) TAcommentTXT.push(TAcommentHTMLup1st.format(comment));
              else if (tmp == 6) TAcommentTXT.push(TAcommentHTMLdown1st.format(comment));
            }
            tmp = 0;
            comment = "";
            for (i = dict[benchmark].length - 1; i >= 0; i--) {
              if (dict[benchmark][i][0] != dict[MDQ][dict[MDQ].length - 1][0]) dict[benchmark].pop();
              else break;
            }
            var divergenceResult = divergence(benchmark, "Margin Debt Quarterly Avg", dict[benchmark], dict[MDQ], 3, 5);
            tmp = divergenceResult[0];
            comment = divergenceResult[1];
            if (comment != "") {
              if (tmp == 1) TAcommentTXT.push(TAcommentHTMLup.format(comment));
              else if (tmp == 6) TAcommentTXT.push(TAcommentHTMLdown.format(comment));
            }
            tmp = 0;
            comment = "";
            for (i = dict[benchmark].length - 1; i >= 0; i--) {
              if (dict[benchmark][i][0] != dict[MDY][dict[MDY].length - 1][0]) dict[benchmark].pop();
              else break;
            }
            var divergenceResult = divergence(benchmark, "Margin Debt Yearly Avg", dict[benchmark], dict[MDY], 3, 5);
            tmp = divergenceResult[0];
            comment = divergenceResult[1];
            if (comment != "") {
              if (tmp == 1) TAcommentTXT.push(TAcommentHTMLup.format(comment));
              else if (tmp == 6) TAcommentTXT.push(TAcommentHTMLdown.format(comment));
            }
            document.getElementById("marginComment").innerHTML = TAcommentTXT.join("") + "</table>";
          }
        },
      });
    } else if (chartcontainer == "chartcontainerC1") {
      var tmpname = data.toUpperCase();
      var isMobile = window.mobileAndTabletcheck();
      var sectorDict = new Object();
      $.ajax({
        url: "db_sectorperformance_get.php?data=" + tmpname,
        success: function (result) {
          var rows = result.split(/\r?\n|\r/);
          var dict_sector = new Object();
          var datestr1 = "";
          for (var i = 0; i < rows.length; i++) {
            var fields = rows[i].split("_");
            if (fields.length == 5) {
              var datestr = "";
              var d = new Date(fields[1]);
              if (d.getTime() === d.getTime()) {
                datestr = fields[1];
                fields[1] = "Market";
                datestr1 = datestr;
              }
              if (dict_sector[fields[0]]) {
                dict_sector[fields[0]].push([
                  fields[1],
                  parseFloat(fields[2]),
                  parseFloat(fields[3]),
                  parseFloat(fields[4]),
                  datestr,
                ]);
              } else {
                dict_sector[fields[0]] = [
                  [fields[1], parseFloat(fields[2]), parseFloat(fields[3]), parseFloat(fields[4]), datestr],
                ];
              }
              sectorDict[fields[1]] = [parseFloat(fields[2]), parseFloat(fields[3]), parseFloat(fields[4]), datestr1];
            }
          }
          if (isMobile && showbar === "") {
            if (sort !== "") showbar = sort;
            else showbar = "1";
          }
          var chart1 = sectorPerformance(
            "barcontainer1",
            exchangeName,
            "=" + data.toUpperCase(),
            dict_sector[tmpname],
            false,
            sort,
            showbar,
            true,
          );
          $(window).resize(function () {
            setLabelEvent(chart1, data.toUpperCase(), true);
          });
          setLabelEvent(chart1, data.toUpperCase(), true);
          anychart.data.loadJsonFile("db_treemap_get.php?data=" + tmpname, function (data) {
            var longperiod = 200;
            if (exchangeName == "Hong Kong" || exchangeName == "Shanghai" || exchangeName == "Shenzhen")
              longperiod = 250;
            var subtitle = data[0].product;
            var dd = bubbleData(data, sectorDict);
            const d1_movers = getTopBottom10Movers(dd.d1);
            const d5_movers = getTopBottom10Movers(dd.d5);
            const d20_movers = getTopBottom10Movers(dd.d20);
            renderMovers("moverA1", d1_movers, subtitle, tmpname, "1 Day Performance");
            renderMovers("moverB1", d5_movers, subtitle, tmpname, "5 Days Performance");
            renderMovers("moverC1", d20_movers, subtitle, tmpname, "20 Days Performance");
            const dd_highlow = getTopBottom10HighLow(dd.hl250);
            const dd_MA50_long = getTopBottom10MA(dd.ma50_long);
            const dd_rsi = getTopBottom10HighLow(dd.rsi14w_d);
            renderMoversXY("highlowA1", dd_highlow, subtitle, tmpname, "250-Day High & 250-Day Low");
            renderMoversXY("MA50_LongB1", dd_MA50_long, subtitle, tmpname, `MA${longperiod} & MA50`, `MA${longperiod}`);
            renderMoversXY("RSIC1", dd_rsi, subtitle, tmpname, "RSI Weekly & RSI Daily", "RSI");
            treemap(data, "treecontainerA1", 1, 1, sectorDict, isMobile, highlight);
            bubble(
              dd.d1,
              "bubblecontainerA1",
              1,
              "Stock Performance vs Relative Volume",
              subtitle,
              "1 Day",
              "1 Day Return %",
              "1-day Volume relative to 5-day Volume Avg",
              null,
              null,
              "x",
              true,
              true,
              null,
              null,
              true,
              1,
              0,
              highlight,
            );
            bubble(
              dd.hl250,
              "tabubblecontainerA1",
              1,
              "% From 250-Day High vs 250-Day Low",
              subtitle,
              "",
              "% Below 250-Day High",
              "% Above 250-Day Low",
              null,
              1,
              "",
              false,
              false,
              true,
              true,
              false,
              0,
              0,
              highlight,
            );
            setTimeout(function () {
              treemap(data, "treecontainerB1", 1, 5, sectorDict, isMobile, highlight);
              bubble(
                dd.d5,
                "bubblecontainerB1",
                1,
                "Stock Performance vs Relative Volume",
                subtitle,
                "5 Days",
                "5 Days Return %",
                "5-day Volume Avg relative to 20-day Volume Avg",
                null,
                null,
                "x",
                true,
                true,
                null,
                null,
                true,
                1,
                0,
                highlight,
              );
              bubble(
                dd.ma50_long,
                "tabubblecontainerB1",
                1,
                "% From MA" + longperiod + " vs MA50",
                subtitle,
                "",
                "% From MA" + longperiod,
                "% From MA50",
                null,
                null,
                "",
                false,
                true,
                true,
                true,
                true,
                0,
                0,
                highlight,
              );
            }, 100);
            setTimeout(function () {
              treemap(data, "treecontainerC1", 1, 20, sectorDict, isMobile, highlight);
              bubble(
                dd.d20,
                "bubblecontainerC1",
                1,
                "Stock Performance vs Relative Volume",
                subtitle,
                "20 Days",
                "20 Days Return %",
                "20-day Volume Avg relative to 60-day Volume Avg",
                null,
                null,
                "x",
                true,
                true,
                null,
                null,
                true,
                1,
                0,
                highlight,
              );
              bubble(
                dd.rsi14w_d,
                "tabubblecontainerC1",
                1,
                "RSI Weekly vs RSI Daily",
                subtitle,
                "",
                "RSI Weekly",
                "RSI Daily",
                null,
                null,
                "",
                false,
                false,
                false,
                false,
                true,
                50,
                50,
                highlight,
              );
            }, 100);
            var dataTop10 = dd.d1.slice(0, 10);
            codeStrSQL = "";
            var codeArray = [];
            for (var i = 0; i < dataTop10.length; i++) {
              codeStrSQL += dataTop10[i].code;
              if (i < dataTop10.length - 1) codeStrSQL += ",";
              codeArray.push(dataTop10[i].code);
            }
            var dict = new Object();
            var daydict = {
              0: "00",
              1: "01",
              2: "02",
              3: "03",
              4: "04",
              5: "05",
              6: "06",
              7: "07",
              8: "08",
              9: "09",
              A: "10",
              B: "11",
              C: "12",
              D: "13",
              E: "14",
              F: "15",
              G: "16",
              H: "17",
              I: "18",
              J: "19",
              K: "20",
              L: "21",
              M: "22",
              N: "23",
              O: "24",
              P: "25",
              Q: "26",
              R: "27",
              S: "28",
              T: "29",
              U: "30",
              V: "31",
            };
            var isIEX = 0;
            if (tmpname == "NYSE" || tmpname == "NASDAQ") isIEX = 1;
            $.ajax({
              url: "db_top10_get.php?data=" + encodeURIComponent(codeStrSQL) + "&isIEX=" + isIEX,
              success: function (result) {
                var jsonObject = result.split(/\r?\n|\r/);
                for (var i = 0; i < jsonObject.length; i++) {
                  if ((jsonObject[i].match(/,/g) || []).length == 1) jsonObject[i] = "," + jsonObject[i];
                  var row = jsonObject[i].split(",");
                  if (row.length == 3) {
                    if (row[1].length == 1)
                      row[1] =
                        previousDate.substring(0, 7) +
                        row[1].substring(0, row[1].length - 1) +
                        daydict[row[1].substring(row[1].length - 1)];
                    else if (row[1].length == 3)
                      row[1] =
                        previousDate.substring(0, 5) +
                        row[1].substring(0, row[1].length - 1) +
                        daydict[row[1].substring(row[1].length - 1)];
                    else if (row[1].length == 5)
                      row[1] =
                        "20" + row[1].substring(0, row[1].length - 1) + daydict[row[1].substring(row[1].length - 1)];
                    row[1] = row[1].replace("-", "");
                  }
                  if (row.length == 3) {
                    if (row[0] != "") previousName = row[0];
                    else row[0] = previousName;
                    row[2] /= 1;
                    row[1] = row[1].substr(0, 4) + "-" + row[1].substr(4, 2) + "-" + row[1].substr(6, 2);
                    var previousDate = row[1];
                    if (dict[row[0]]) {
                      dict[row[0]].push([new Date(row[1]).getTime(), row[2]]);
                    } else {
                      dict[row[0]] = [[new Date(row[1]).getTime(), row[2]]];
                    }
                  }
                }
                dict["tmp"] = [[1, 1]];
                codeArray.push("tmp");
                var browserwidth =
                  document.documentElement.clientWidth || document.body.clientWidth || window.innerWidth;
                var rangeselector = 4;
                var creditYoffset = 26;
                if (browserwidth > 576) {
                  rangeselector = 6;
                  creditYoffset = 0;
                }
                stockCompare(
                  "top10container",
                  dict,
                  codeArray,
                  exchangeName + " Top 10 Market Cap Stocks Performance",
                  "",
                  "Performance %",
                  "",
                  "day",
                  rangeselector,
                  -560 + creditYoffset,
                  1,
                  true,
                  true,
                  dataTop10,
                );
              },
            });
          });
        },
      });
    } else if (chartcontainer == "chartcontainerD1") {
      var dict = new Object();
      $.ajax({
        url: "db_valuationbandsIndex_get.php?data=" + benchmark,
        success: function (result) {
          var EPS = [];
          var pricedata = "";
          var jsonObject = result.split(/\r?\n|\r/);
          for (var i = 0; i < jsonObject.length; i++) {
            if ((jsonObject[i].match(/,/g) || []).length == 1) jsonObject[i] = "," + jsonObject[i];
            var row = jsonObject[i].split(",");
            if (i == 0) {
              row[1] = "20" + row[1].substring(0, row[1].length - 1) + daydict[row[1].substring(row[1].length - 1)];
            } else if (row.length == 3) {
              if (row[1].length == 1)
                row[1] =
                  previousDate.substring(0, 7) +
                  row[1].substring(0, row[1].length - 1) +
                  daydict[row[1].substring(row[1].length - 1)];
              else if (row[1].length == 3)
                row[1] =
                  previousDate.substring(0, 5) +
                  row[1].substring(0, row[1].length - 1) +
                  daydict[row[1].substring(row[1].length - 1)];
              else if (row[1].length == 5)
                row[1] = "20" + row[1].substring(0, row[1].length - 1) + daydict[row[1].substring(row[1].length - 1)];
              row[1] = row[1].replace("-", "");
            }
            if (row.length == 3) {
              row[1] = row[1].substr(0, 4) + "-" + row[1].substr(4, 2) + "-" + row[1].substr(6, 2);
              if (row[0] != "") previousName = row[0];
              else row[0] = previousName;
              if (row[0] == valuationIdx) EPS.push(row[1] + ";" + row[2]);
              else if (row[0] == benchmark) pricedata += row[1] + "," + row[2] + "\n";
              var previousDate = row[1];
            }
          }
          EPS.reverse();
          var latestepsdate = EPS[EPS.length - 1].split(";")[0];
          var datearray = latestepsdate.split("-");
          var year = datearray[0];
          var month = datearray[1];
          var day = 31;
          if (month == 4 || month == 6 || month == 9 || month == 11) day = 30;
          else if (month == 2) {
            day = 28;
            if ((year % 4 == 0 && year % 100 != 0) || year % 400 == 0) day = 29;
          }
          EPS[EPS.length - 1] = year + "-" + month + "-" + day + ";" + EPS[EPS.length - 1].split(";")[1];
          document.getElementById("valuationComment").innerHTML = Pxband(
            benchmark,
            EPS,
            pricedata,
            "PE Band",
            chartcontainer,
            "M 0 10 L 10 0 M -1 1 L 1.1 -1 M 9 11 L 11 9",
            "M 0 0 L 10 10 M 9 -1 L 11 1 M -1 9 L 1.1 11",
            benchmarkname,
            exchangeName,
          )[0];
        },
      });
      if (benchmark == "SPY") {
        var dict2 = new Object();
        $.ajax({
          url: "db_get_SP500_ratio.php",
          success: function (result) {
            var jsonObject = result.split(/\r?\n|\r/);
            for (var i = 0; i < jsonObject.length; i++) {
              var row = jsonObject[i].split(",");
              if (row.length == 3) {
                if (row[0] == "A") row[0] = "Shiller PE";
                else if (row[0] == "B") row[0] = "S&P 500 Real Price";
                else if (row[0] == "C") row[0] = "S&P 500 Earnings Yield";
                else if (row[0] == "D") row[0] = "S&P 500 Dividend Yield";
                if (dict2[row[0]]) {
                  dict2[row[0]].push([new Date(row[1]).getTime(), parseFloat(row[2])]);
                } else {
                  dict2[row[0]] = [[new Date(row[1]).getTime(), parseFloat(row[2])]];
                }
              }
            }
            var browserwidth = document.documentElement.clientWidth || document.body.clientWidth || window.innerWidth;
            var rangeselector = 6;
            highstock(
              "chartcontainerD2",
              dict2,
              ["S&P 500 Real Price", "Shiller PE"],
              "Shiller PE - Cyclically Adjusted PE (CAPE)",
              exchangeName,
              "S&P 500 Real Price",
              "Shiller PE Ratio",
              null,
              null,
              "month",
              rangeselector,
              "line",
              1,
              creditY,
              NaN,
              "logarithmic",
            );
            highstock(
              "chartcontainerD3",
              dict2,
              ["S&P 500 Real Price", "S&P 500 Earnings Yield", "S&P 500 Dividend Yield"],
              "S&P 500 Earnings Yield & Dividend Yield",
              exchangeName,
              "S&P 500 Real Price",
              "Yield %",
              null,
              null,
              "month",
              rangeselector,
              "line",
              1,
              creditY,
              NaN,
              "logarithmic",
            );
          },
        });
      }
    } else if (chartcontainer == "chartcontainerE1") {
      var dict = new Object();
      $.ajax({
        url: "db_market_get.php?data=" + data + "Adv",
        success: function (result) {
          var jsonObject = result.split(/\r?\n|\r/);
          for (var i = 0; i < jsonObject.length; i++) {
            if ((jsonObject[i].match(/,/g) || []).length == 1) jsonObject[i] = "," + jsonObject[i];
            var row = jsonObject[i].split(",");
            if (i == 0) {
              row[1] = "20" + row[1].substring(0, row[1].length - 1) + daydict[row[1].substring(row[1].length - 1)];
            } else if (row.length == 3) {
              if (row[1].length == 1)
                row[1] =
                  previousDate.substring(0, 7) +
                  row[1].substring(0, row[1].length - 1) +
                  daydict[row[1].substring(row[1].length - 1)];
              else if (row[1].length == 3)
                row[1] =
                  previousDate.substring(0, 5) +
                  row[1].substring(0, row[1].length - 1) +
                  daydict[row[1].substring(row[1].length - 1)];
              else if (row[1].length == 5)
                row[1] = "20" + row[1].substring(0, row[1].length - 1) + daydict[row[1].substring(row[1].length - 1)];
              row[1] = row[1].replace("-", "");
            }
            if (row.length == 3) {
              if (row[0] != "") previousName = row[0];
              else row[0] = previousName;
              if (row[0] == "H") row[0] = "XIC.TO";
              else if (row[0] == "I") row[0] = "STW.AX";
              else if (row[0] == "J") row[0] = "ISF.L";
              else if (row[0] == "K") row[0] = "2800.HK";
              else if (row[0] == "L") row[0] = "159903.SZ";
              else if (row[0] == "M") row[0] = "510500.SH";
              else if (row[0] == "N") row[0] = "SPY";
              else if (row[0] == "O") row[0] = "QQQ";
              else if (row[0] == "0") row[0] = "1306.T";
              else if (row[0] == "#") row[0] = "NIFTYIETF.N";
              if (row[0] == ad) {
                row[0] = "Adv";
                row[2] /= 10;
                row[2] = Math.round(row[2]);
              } else row[2] /= 1;
              row[1] = row[1].substr(0, 4) + "-" + row[1].substr(4, 2) + "-" + row[1].substr(6, 2);
              var previousDate = row[1];
              if (dict[row[0]]) {
                dict[row[0]].push([new Date(row[1]).getTime(), row[2]]);
              } else {
                dict[row[0]] = [[new Date(row[1]).getTime(), row[2]]];
              }
              if (row[0] == "Adv") {
                if (dict["Dec"]) {
                  dict["Dec"].push([new Date(row[1]).getTime(), 100 - row[2]]);
                } else {
                  dict["Dec"] = [[new Date(row[1]).getTime(), 100 - row[2]]];
                }
              }
            }
          }
          document.getElementById("adComment").innerHTML = adchart(
            chartcontainer,
            dict,
            [benchmark, "Adv", "Dec"],
            "Advance Decline % (Daily)",
            exchangeName,
            benchmarkname,
            "Adv Dec %",
            0,
            100,
            "day",
            0,
            "column",
          );
        },
      });
      dict = new Object();
      $.ajax({
        url: "db_index_get.php?data=" + data,
        success: function (result) {
          var indexname = "";
          var previousDate = "";
          var previousDateTick = new Date("1900-01-01");
          var jsonObject = result.split(/\r?\n|\r/);
          for (var i = 0; i < jsonObject.length; i++) {
            if ((jsonObject[i].match(/,/g) || []).length == 1) jsonObject[i] = "," + jsonObject[i];
            var row = jsonObject[i].split(",");
            if (i == 0) {
              var startyear = parseInt(row[1].substring(0, 2));
              row[1] =
                (startyear < 15 ? "20" : "19") +
                row[1].substring(0, row[1].length - 1) +
                daydict[row[1].substring(row[1].length - 1)];
            } else if (row.length == 3) {
              if (row[1].length == 1)
                row[1] =
                  previousDate.substring(0, 7) +
                  row[1].substring(0, row[1].length - 1) +
                  daydict[row[1].substring(row[1].length - 1)];
              else if (row[1].length == 3)
                row[1] =
                  previousDate.substring(0, 5) +
                  row[1].substring(0, row[1].length - 1) +
                  daydict[row[1].substring(row[1].length - 1)];
              else if (row[1].length == 5) {
                var tmprow =
                  "19" +
                  row[1].substring(0, row[1].length - 1) +
                  daydict[row[1].substring(row[1].length - 1)].replace("-", "");
                var tmprowTick = new Date(
                  tmprow.substr(0, 4) + "-" + tmprow.substr(4, 2) + "-" + tmprow.substr(6, 2),
                ).getTime();
                if (previousDateTick.getTime() > tmprowTick || previousDateTick.getYear() >= 2e3)
                  row[1] = "20" + row[1].substring(0, row[1].length - 1) + daydict[row[1].substring(row[1].length - 1)];
                else row[1] = tmprow;
              }
              row[1] = row[1].replace("-", "");
            }
            if (row.length > 1 && row[1].length == 8)
              previousDateTick = new Date(row[1].substr(0, 4) + "-" + row[1].substr(4, 2) + "-" + row[1].substr(6, 2));
            if (row.length == 3) {
              if (row[0] != "") previousName = row[0];
              else row[0] = previousName;
              if (row[0] == "1") row[0] = "SPX";
              else if (row[0] == "2") row[0] = "Nas Composite";
              else if (row[0] == "3") row[0] = "UK 100";
              else if (row[0] == "4") row[0] = "Toronto Composite";
              else if (row[0] == "5") row[0] = "Australia 200";
              else if (row[0] == "6") row[0] = "India 50";
              else if (row[0] == "7") row[0] = "Japan 225";
              else if (row[0] == "8") row[0] = "HSI";
              else if (row[0] == "9") row[0] = "Shanghai Composite";
              else if (row[0] == "A") row[0] = "Shenzhen Composite";
              else if (row[0] == "B") row[0] = "BSE Sensex";
              row[2] /= 1;
              row[1] = row[1].substr(0, 4) + "-" + row[1].substr(4, 2) + "-" + row[1].substr(6, 2);
              var previousDate = row[1];
              if (dict[row[0]]) {
                dict[row[0]].push([new Date(row[1]).getTime(), row[2]]);
                if (dict["Daily Return %"])
                  dict["Daily Return %"].push([
                    new Date(row[1]).getTime(),
                    rounding((row[2] / dict[row[0]][dict[row[0]].length - 2][1] - 1) * 100, 100),
                  ]);
                else
                  dict["Daily Return %"] = [
                    [
                      new Date(row[1]).getTime(),
                      rounding((row[2] / dict[row[0]][dict[row[0]].length - 2][1] - 1) * 100, 100),
                    ],
                  ];
              } else {
                dict[row[0]] = [[new Date(row[1]).getTime(), row[2]]];
                indexname = row[0];
              }
            }
          }
          dict[indexname + " Daily"] = dict[indexname];
          dict[indexname + " Weekly"] = dataCompression_weekly(dict[indexname]);
          for (i = 1; i < dict[indexname + " Weekly"].length; i++) {
            if (dict["Weekly Return %"])
              dict["Weekly Return %"].push([
                dict[indexname + " Weekly"][i][0],
                rounding((dict[indexname + " Weekly"][i][1] / dict[indexname + " Weekly"][i - 1][1] - 1) * 100, 100),
              ]);
            else
              dict["Weekly Return %"] = [
                [
                  dict[indexname + " Weekly"][i][0],
                  rounding((dict[indexname + " Weekly"][i][1] / dict[indexname + " Weekly"][i - 1][1] - 1) * 100, 100),
                ],
              ];
          }
          dict[indexname + " Monthly"] = dataCompression_monthly(dict[indexname]);
          for (i = 1; i < dict[indexname + " Monthly"].length; i++) {
            if (dict["Monthly Return %"])
              dict["Monthly Return %"].push([
                dict[indexname + " Monthly"][i][0],
                rounding((dict[indexname + " Monthly"][i][1] / dict[indexname + " Monthly"][i - 1][1] - 1) * 100, 100),
              ]);
            else
              dict["Monthly Return %"] = [
                [
                  dict[indexname + " Monthly"][i][0],
                  rounding(
                    (dict[indexname + " Monthly"][i][1] / dict[indexname + " Monthly"][i - 1][1] - 1) * 100,
                    100,
                  ),
                ],
              ];
          }
          dict[indexname + " Yearly"] = dataCompression_yearly(dict[indexname]);
          for (i = 1; i < dict[indexname + " Yearly"].length; i++) {
            if (dict["Yearly Return %"])
              dict["Yearly Return %"].push([
                dict[indexname + " Yearly"][i][0],
                rounding((dict[indexname + " Yearly"][i][1] / dict[indexname + " Yearly"][i - 1][1] - 1) * 100, 100),
              ]);
            else
              dict["Yearly Return %"] = [
                [
                  dict[indexname + " Yearly"][i][0],
                  rounding((dict[indexname + " Yearly"][i][1] / dict[indexname + " Yearly"][i - 1][1] - 1) * 100, 100),
                ],
              ];
          }
          delete dict[indexname];
          var browserwidth = document.documentElement.clientWidth || document.body.clientWidth || window.innerWidth;
          var rangeselector = 0;
          if (browserwidth > 576) rangeselector = 2;
          highstock(
            "chartcontainerE2",
            dict,
            [indexname + " Daily", "Daily Return %"],
            indexname + " Index (Daily Return %)",
            "",
            indexname,
            "Daily Return %",
            null,
            null,
            "day",
            rangeselector,
            "column",
            1,
            creditY + 2,
            null,
            "logarithmic",
            false,
            true,
            "close",
            Infinity,
            false,
            false,
          );
          document.getElementById("dailyReturnComment").innerHTML = returnComment(
            indexname,
            dict[indexname + " Daily"],
            dict["Daily Return %"],
            "days",
          );
          highstock(
            "chartcontainerE3",
            dict,
            [indexname + " Weekly", "Weekly Return %"],
            indexname + " Index (Weekly Return %)",
            "",
            indexname,
            "Weekly Return %",
            null,
            null,
            "day",
            4,
            "column",
            1,
            creditY + 2,
            null,
            "logarithmic",
            false,
            true,
            "close",
            Infinity,
            false,
            false,
          );
          document.getElementById("weeklyReturnComment").innerHTML = returnComment(
            indexname,
            dict[indexname + " Weekly"],
            dict["Weekly Return %"],
            "weeks",
          );
          highstock(
            "chartcontainerE4",
            dict,
            [indexname + " Monthly", "Monthly Return %"],
            indexname + " Index (Monthly Return %)",
            "",
            indexname,
            "Monthly Return %",
            null,
            null,
            "day",
            3,
            "column",
            1,
            creditY + 2,
            null,
            "logarithmic",
            false,
            true,
            "close",
            Infinity,
            false,
            false,
            [
              { type: "ytd", text: "YTD" },
              { type: "year", count: 1, text: "1y" },
              { type: "year", count: 5, text: "5y" },
              { type: "year", count: 10, text: "10y" },
              { type: "year", count: 20, text: "20y" },
              { type: "year", count: 30, text: "30y" },
              { type: "all", text: "All" },
            ],
          );
          document.getElementById("monthlyReturnComment").innerHTML = returnComment(
            indexname,
            dict[indexname + " Monthly"],
            dict["Monthly Return %"],
            "months",
          );
          highstock(
            "chartcontainerE5",
            dict,
            [indexname + " Yearly", "Yearly Return %"],
            indexname + " Index (Yearly Return %)",
            "",
            indexname,
            "Yearly Return %",
            null,
            null,
            "day",
            6,
            "column",
            1,
            creditY + 2,
            null,
            "logarithmic",
            false,
            true,
            "close",
            Infinity,
            false,
            false,
            [
              { type: "year", count: 5, text: "5y" },
              { type: "year", count: 10, text: "10y" },
              { type: "year", count: 15, text: "15y" },
              { type: "year", count: 20, text: "20y" },
              { type: "year", count: 30, text: "30y" },
              { type: "year", count: 50, text: "50y" },
              { type: "all", text: "All" },
            ],
          );
          document.getElementById("yearlyReturnComment").innerHTML = returnComment(
            indexname,
            dict[indexname + " Yearly"],
            dict["Yearly Return %"],
            "years",
          );
          seasonality(
            "chartcontainerYearlyTrend",
            dict,
            indexname,
            "#monthlytable",
            "#slider",
            "monthlytabletitle",
            "chartcontainerSeasonality",
            dict[indexname + " Daily"][0][1],
            dict[indexname + " Daily"],
          );
        },
      });
    } else if (chartcontainer == "chartcontainerF1") {
      var dict = new Object();
      $.ajax({
        url: "db_get_CCASS_market.php",
        success: function (result) {
          var jsonObject = result.split(/\r?\n|\r/);
          for (var i = 0; i < jsonObject.length; i++) {
            var row = jsonObject[i].split(",");
            if (row.length == 3) {
              if (dict["2800.HK"]) {
                dict["2800.HK"].push([new Date(row[0]).getTime(), parseFloat(row[2])]);
              } else {
                dict["2800.HK"] = [[new Date(row[0]).getTime(), parseFloat(row[2])]];
              }
              if (dict["Southbound Flow $ (mil)"]) {
                dict["Southbound Flow $ (mil)"].push([new Date(row[0]).getTime(), parseFloat(row[1])]);
              } else {
                dict["Southbound Flow $ (mil)"] = [[new Date(row[0]).getTime(), parseFloat(row[1])]];
              }
            }
          }
          var monthlyFund = 0;
          if (dict["Southbound Flow $ (mil)"].length > 0) {
            var lastdate = new Date(dict["Southbound Flow $ (mil)"][dict["Southbound Flow $ (mil)"].length - 1][0]);
            monthlyFund = dict["Southbound Flow $ (mil)"][dict["Southbound Flow $ (mil)"].length - 1][1];
            for (var i = dict["Southbound Flow $ (mil)"].length - 2; i >= 0; i--) {
              var tmpdate = new Date(dict["Southbound Flow $ (mil)"][i][0]);
              if (tmpdate.getFullYear() == lastdate.getFullYear() && tmpdate.getMonth() == lastdate.getMonth()) {
                monthlyFund += dict["Southbound Flow $ (mil)"][i][1];
              } else break;
            }
            var seriesname = [];
            var count = 0;
            for (var i = 1; i < dict["Southbound Flow $ (mil)"].length; i++) {
              var tmpdate = new Date(dict["Southbound Flow $ (mil)"][i][0]);
              if (lastdate.getFullYear() - 4 > tmpdate.getFullYear()) continue;
              else {
                if (dict[tmpdate.getFullYear()]) {
                  dict[tmpdate.getFullYear()].push([
                    dayofyear(tmpdate),
                    Math.round(
                      dict[tmpdate.getFullYear()][dict[tmpdate.getFullYear()].length - 1][1] +
                        dict["Southbound Flow $ (mil)"][i][1],
                    ),
                  ]);
                } else {
                  dict[tmpdate.getFullYear()] = [[dayofyear(tmpdate), dict["Southbound Flow $ (mil)"][i][1]]];
                  seriesname[count] = tmpdate.getFullYear();
                  count++;
                }
              }
            }
            var last_year_index;
            lastdate = new Date(dict["2800.HK"][dict["2800.HK"].length - 1][0]);
            for (var i = dict["2800.HK"].length - 2; i >= 0; i--) {
              var tmpdate = new Date(dict["2800.HK"][i][0]);
              if (tmpdate.getFullYear() != lastdate.getFullYear()) {
                last_year_index = i;
                break;
              }
            }
            for (var i = last_year_index + 1; i < dict["2800.HK"].length; i++) {
              var tmpdate = new Date(dict["2800.HK"][i][0]);
              if (dict["2800.HK_%"]) {
                dict["2800.HK_%"].push([
                  dayofyear(tmpdate),
                  rounding((dict["2800.HK"][i][1] / dict["2800.HK"][last_year_index][1] - 1) * 100, 100),
                ]);
              } else {
                dict["2800.HK_%"] = [
                  [
                    dayofyear(tmpdate),
                    rounding((dict["2800.HK"][i][1] / dict["2800.HK"][last_year_index][1] - 1) * 100, 100),
                  ],
                ];
              }
            }
          }
          var browserwidth = document.documentElement.clientWidth || document.body.clientWidth || window.innerWidth;
          var rangeselector = 0;
          if (browserwidth > 576) rangeselector = 2;
          highstock(
            "chartcontainerF1",
            dict,
            ["2800.HK", "Southbound Flow $ (mil)"],
            "HK Stock Connect Southbound Fund Flow (Daily)",
            "",
            benchmarkname,
            "Daily Southbound Flow $ (mil)",
            null,
            null,
            "day",
            rangeselector,
            "column",
            1,
            creditY + 2,
            null,
            "linear",
            false,
            true,
            "sum",
          );
          document.getElementById("dailyCCASSComment").innerHTML = CCASSComment(dict["Southbound Flow $ (mil)"], "day");
          highstock(
            "chartcontainerF2",
            dict,
            ["2800.HK", "Southbound Flow $ (mil)"],
            "HK Stock Connect Southbound Fund Flow (Monthly)",
            "",
            benchmarkname,
            "Monthly Southbound Flow $ (mil)",
            null,
            null,
            "month",
            5,
            "column",
            1,
            creditY + 2,
            null,
            "linear",
            false,
            true,
            "sum",
            monthlyFund,
          );
          document.getElementById("monthlyCCASSComment").innerHTML = CCASSComment(
            CCASSmonthlyCompression(dict["Southbound Flow $ (mil)"]),
            "month",
          );
          var benchmark_title = "2800.HK " + seriesname[4] + " Return %";
          var text_array = [];
          var text_count = 0;
          var chart = Highcharts.chart("chartcontainerF3", {
            title: { text: "HK Stock Connect Southbound Cumulative Annual Fund Flow", style: { fontSize: "16px" } },
            chart: { style: { fontFamily: "Montserrat" } },
            plotOptions: {
              series: {
                dataLabels: {
                  enabled: true,
                  align: "right",
                  x: 4,
                  formatter: function () {
                    if (this.point.index == this.series.points.length - 1 && this.series.index != 0) {
                      var fontsize = "";
                      if (this.series.index == 5) fontsize = ";font-size:14";
                      return '<span style="color:' + this.point.color + fontsize + '">' + this.series.name + "</span> ";
                    } else {
                      return null;
                    }
                  },
                  crop: false,
                  overflow: false,
                },
              },
            },
            xAxis: {
              crosshair: { color: "#9d81ba88" },
              title: { text: "Day of Year" },
              tickInterval: 30,
              tickAmount: 12,
              ceiling: 366,
              visible: true,
              dateTimeLabelFormaty: { month: "%b" },
              min: 1,
              max: 366,
              minPadding: 0,
              maxPadding: 0,
              labels: { rotation: browserwidth <= 576 ? -45 : 0 },
              plotLines: [
                {
                  color: "#c9c9c9",
                  value: 1,
                  width: 0,
                  dashStyle: "Dash",
                  label: { text: "Q1", rotation: 0, style: { color: "#c9c9c9", fontSize: "14px" }, x: 1, y: 12 },
                },
                {
                  color: "#c9c9c9",
                  value: 91,
                  dashStyle: "Dash",
                  label: { text: "Q2", rotation: 0, style: { color: "#c9c9c9", fontSize: "14px" }, x: 1, y: 12 },
                },
                {
                  color: "#c9c9c9",
                  value: 182,
                  dashStyle: "Dash",
                  label: { text: "Q3", rotation: 0, style: { color: "#c9c9c9", fontSize: "14px" }, x: 1, y: 12 },
                },
                {
                  color: "#c9c9c9",
                  value: 274,
                  dashStyle: "Dash",
                  label: { text: "Q4", rotation: 0, style: { color: "#c9c9c9", fontSize: "14px" }, x: 1, y: 12 },
                },
              ],
            },
            yAxis: [
              {
                title: {
                  text: benchmark_title,
                  style: { color: new Highcharts.Color(Highcharts.getOptions().colors[0]).setOpacity(1).get() },
                },
                lineWidth: 1,
                opposite: true,
                showLastLabel: true,
                tickAmount: 8,
                labels: {
                  y: 5,
                  align: "right",
                  reserveSpace: true,
                  style: { color: new Highcharts.Color(Highcharts.getOptions().colors[0]).setOpacity(1).get() },
                },
              },
              {
                crosshair: { color: "#9d81ba88" },
                title: { text: "Cumulative Southbound Flow $ (mil)" },
                lineWidth: 1,
                tickAmount: 8,
                opposite: false,
                plotLines: [{ color: "#dadada", value: 0, width: 4 }],
              },
            ],
            credits: {
              enabled: true,
              text: "360MiQ.com",
              href: "",
              style: { fontSize: "11px", cursor: "arrow" },
              position: { align: "left", x: 85, y: creditY - 50 },
            },
            labels: { align: "right", step: 30, x: 0, y: 0 },
            tooltip: {
              shared: true,
              split: false,
              enabled: true,
              formatter: function (tooltip) {
                return this.points.reduce(
                  function (s, point) {
                    var mil = " ";
                    var dollar = "";
                    if (point.series.index > 0) {
                      mil = " mil";
                      dollar = "$";
                    }
                    if (point.y > 0)
                      return (
                        s +
                        '<br><span style="color:' +
                        point.series.color +
                        '">●</span> ' +
                        point.series.name +
                        ": " +
                        "<b>+" +
                        dollar +
                        point.y +
                        mil +
                        "</b>"
                      );
                    else if (point.y < 0)
                      return (
                        s +
                        '<br><span style="color:' +
                        point.series.color +
                        '">●</span> ' +
                        point.series.name +
                        ": " +
                        '<span style="color:red;font-weight:bold">-' +
                        dollar +
                        Math.abs(point.y) +
                        mil +
                        "</span>"
                      );
                    else
                      return (
                        s +
                        '<br><span style="color:' +
                        point.series.color +
                        '">●</span> ' +
                        point.series.name +
                        ": " +
                        "<b>±" +
                        dollar +
                        point.y +
                        mil +
                        "</b>"
                      );
                  },
                  "Day Of Year: <b>" + this.x + "<b>",
                );
              },
            },
            legend: {
              enabled: true,
              borderWidth: 0,
              layout: "horizontal",
              labelFormatter: function () {
                return '<span style="color:' + this.color + '">' + this.name + "</span>";
              },
            },
            series: [
              {
                name: benchmark_title,
                color: new Highcharts.Color(Highcharts.getOptions().colors[0]).setOpacity(1).get(),
                lineWidth: 1,
                shadow: true,
                data: dict["2800.HK_%"],
                marker: { enabled: false },
                yAxis: 0,
                dashStyle: "Dash",
              },
              {
                name: seriesname[0],
                color: "#00BAFF",
                data: dict[seriesname[0]],
                marker: { enabled: false },
                yAxis: 1,
              },
              {
                name: seriesname[1],
                color: "#F88888",
                data: dict[seriesname[1]],
                marker: { enabled: false },
                yAxis: 1,
              },
              {
                name: seriesname[2],
                color: "#F9C82A",
                data: dict[seriesname[2]],
                marker: { enabled: false },
                yAxis: 1,
              },
              {
                name: seriesname[3],
                color: "#03ACA8",
                data: dict[seriesname[3]],
                marker: { enabled: false },
                yAxis: 1,
              },
              {
                name: seriesname[4],
                color: "#F3088D",
                lineWidth: 3,
                data: dict[seriesname[4]],
                marker: { enabled: false },
                yAxis: 1,
              },
            ],
          });
          let netfund0 = dict[seriesname[4]][dict[seriesname[4]].length - 1][1];
          const dayyear = dict[seriesname[4]][dict[seriesname[4]].length - 1][0];
          let netfund1 = 0;
          for (let i = 0; dict[seriesname[3]][i][0] <= dayyear && i < dict[seriesname[3]].length; i++) {
            netfund1 = dict[seriesname[3]][i][1];
          }
          document.getElementById("yearlyCCASSComment").innerHTML = CCASSyearlyComment(
            seriesname[4],
            netfund0,
            seriesname[3],
            netfund1,
          );
        },
      });
    } else if (chartcontainer == "chartcontainerG1") {
      var price = new Object();
      var rent = new Object();
      var rent_price_ratio = new Object();
      var r_c_v_t = new Object();
      $.ajax({
        url: "db_get_HKHousing.php",
        success: function (result) {
          var jsonObject = result.split(/\r?\n|\r/);
          for (var i = 0; i < jsonObject.length; i++) {
            var row = jsonObject[i].split(",");
            if (row.length == 4) {
              if (r_c_v_t["Completion_column"]) {
                if (!isNaN(parseFloat(row[1])))
                  r_c_v_t["Completion_column"].push([new Date(row[0] + "-12-31").getTime(), parseFloat(row[1])]);
              } else if (!isNaN(parseFloat(row[1]))) {
                r_c_v_t["Completion_column"] = [[new Date(row[0] + "-12-31").getTime(), parseFloat(row[1])]];
              }
              if (r_c_v_t["Vacancy %_column_newY"]) {
                if (!isNaN(parseFloat(row[2])))
                  r_c_v_t["Vacancy %_column_newY"].push([new Date(row[0] + "-12-31").getTime(), parseFloat(row[2])]);
              } else if (!isNaN(parseFloat(row[2]))) {
                r_c_v_t["Vacancy %_column_newY"] = [[new Date(row[0] + "-12-31").getTime(), parseFloat(row[2])]];
              }
              if (r_c_v_t["Takeup_column"]) {
                if (!isNaN(parseFloat(row[3])))
                  r_c_v_t["Takeup_column"].push([new Date(row[0] + "-12-31").getTime(), parseFloat(row[3])]);
              } else if (!isNaN(parseFloat(row[2]))) {
                r_c_v_t["Takeup_column"] = [[new Date(row[0] + "-12-31").getTime(), parseFloat(row[3])]];
              }
            } else if (row.length == 19) {
              if (price["A"]) {
                if (!isNaN(parseFloat(row[1]))) price["A"].push([new Date(row[0]).getTime(), parseFloat(row[1])]);
              } else if (!isNaN(parseFloat(row[1]))) {
                price["A"] = [[new Date(row[0]).getTime(), parseFloat(row[1])]];
              }
              if (price["B"]) {
                if (!isNaN(parseFloat(row[2]))) price["B"].push([new Date(row[0]).getTime(), parseFloat(row[2])]);
              } else if (!isNaN(parseFloat(row[2]))) {
                price["B"] = [[new Date(row[0]).getTime(), parseFloat(row[2])]];
              }
              if (price["C"]) {
                if (!isNaN(parseFloat(row[3]))) price["C"].push([new Date(row[0]).getTime(), parseFloat(row[3])]);
              } else if (!isNaN(parseFloat(row[3]))) {
                price["C"] = [[new Date(row[0]).getTime(), parseFloat(row[3])]];
              }
              if (price["D"]) {
                if (!isNaN(parseFloat(row[4]))) price["D"].push([new Date(row[0]).getTime(), parseFloat(row[4])]);
              } else if (!isNaN(parseFloat(row[4]))) {
                price["D"] = [[new Date(row[0]).getTime(), parseFloat(row[4])]];
              }
              if (price["E"]) {
                if (!isNaN(parseFloat(row[5]))) price["E"].push([new Date(row[0]).getTime(), parseFloat(row[5])]);
              } else if (!isNaN(parseFloat(row[5]))) {
                price["E"] = [[new Date(row[0]).getTime(), parseFloat(row[5])]];
              }
              if (price["Residential"]) {
                if (!isNaN(parseFloat(row[6])))
                  price["Residential"].push([new Date(row[0]).getTime(), parseFloat(row[6])]);
              } else if (!isNaN(parseFloat(row[6]))) {
                price["Residential"] = [[new Date(row[0]).getTime(), parseFloat(row[6])]];
              }
              if (i == jsonObject.length - 2) {
                if (r_c_v_t["Residential"]) {
                  r_c_v_t["Residential"].push([
                    price["Residential"][price["Residential"].length - 1][0],
                    price["Residential"][price["Residential"].length - 1][1],
                  ]);
                } else {
                  r_c_v_t["Residential"] = [
                    [
                      price["Residential"][price["Residential"].length - 1][0],
                      price["Residential"][price["Residential"].length - 1][1],
                    ],
                  ];
                }
              } else if (
                price["Residential"].length > 1 &&
                new Date(price["Residential"][price["Residential"].length - 1][0]).getFullYear() >
                  new Date(price["Residential"][price["Residential"].length - 2][0]).getFullYear()
              ) {
                if (r_c_v_t["Residential"]) {
                  r_c_v_t["Residential"].push([
                    new Date(
                      new Date(price["Residential"][price["Residential"].length - 2][0]).getFullYear() + "-12-31",
                    ).getTime(),
                    price["Residential"][price["Residential"].length - 2][1],
                  ]);
                } else {
                  r_c_v_t["Residential"] = [
                    [
                      new Date(
                        new Date(price["Residential"][price["Residential"].length - 2][0]).getFullYear() + "-12-31",
                      ).getTime(),
                      price["Residential"][price["Residential"].length - 2][1],
                    ],
                  ];
                }
              }
              if (price["Office"]) {
                if (!isNaN(parseFloat(row[7]))) price["Office"].push([new Date(row[0]).getTime(), parseFloat(row[7])]);
              } else if (!isNaN(parseFloat(row[7]))) {
                price["Office"] = [[new Date(row[0]).getTime(), parseFloat(row[7])]];
              }
              if (price["Retail"]) {
                if (!isNaN(parseFloat(row[8]))) price["Retail"].push([new Date(row[0]).getTime(), parseFloat(row[8])]);
              } else if (!isNaN(parseFloat(row[8]))) {
                price["Retail"] = [[new Date(row[0]).getTime(), parseFloat(row[8])]];
              }
              if (price["Flatted Factory"]) {
                if (!isNaN(parseFloat(row[9])))
                  price["Flatted Factory"].push([new Date(row[0]).getTime(), parseFloat(row[9])]);
              } else if (!isNaN(parseFloat(row[9]))) {
                price["Flatted Factory"] = [[new Date(row[0]).getTime(), parseFloat(row[9])]];
              }
              if (rent["Residential"]) {
                if (!isNaN(parseFloat(row[10])))
                  rent["Residential"].push([new Date(row[0]).getTime(), parseFloat(row[10])]);
              } else if (!isNaN(parseFloat(row[10]))) {
                rent["Residential"] = [[new Date(row[0]).getTime(), parseFloat(row[10])]];
              }
              if (rent["Office"]) {
                if (!isNaN(parseFloat(row[11]))) rent["Office"].push([new Date(row[0]).getTime(), parseFloat(row[11])]);
              } else if (!isNaN(parseFloat(row[11]))) {
                rent["Office"] = [[new Date(row[0]).getTime(), parseFloat(row[11])]];
              }
              if (rent["Retail"]) {
                if (!isNaN(parseFloat(row[12]))) rent["Retail"].push([new Date(row[0]).getTime(), parseFloat(row[12])]);
              } else if (!isNaN(parseFloat(row[12]))) {
                rent["Retail"] = [[new Date(row[0]).getTime(), parseFloat(row[12])]];
              }
              if (rent["Flatted Factory"]) {
                if (!isNaN(parseFloat(row[13])))
                  rent["Flatted Factory"].push([new Date(row[0]).getTime(), parseFloat(row[13])]);
              } else if (!isNaN(parseFloat(row[13]))) {
                rent["Flatted Factory"] = [[new Date(row[0]).getTime(), parseFloat(row[13])]];
              }
              if (rent_price_ratio["Residential"]) {
                if (!isNaN(parseFloat(row[10])) && !isNaN(parseFloat(row[6])))
                  rent_price_ratio["Residential"].push([
                    new Date(row[0]).getTime(),
                    rounding(parseFloat(row[10]) / parseFloat(row[6]), 100),
                  ]);
              } else if (!isNaN(parseFloat(row[10])) && !isNaN(parseFloat(row[6]))) {
                rent_price_ratio["Residential"] = [
                  [new Date(row[0]).getTime(), rounding(parseFloat(row[10]) / parseFloat(row[6]), 100)],
                ];
              }
              if (rent_price_ratio["Office"]) {
                if (!isNaN(parseFloat(row[11])) && !isNaN(parseFloat(row[7])))
                  rent_price_ratio["Office"].push([
                    new Date(row[0]).getTime(),
                    rounding(parseFloat(row[11]) / parseFloat(row[7]), 100),
                  ]);
              } else if (!isNaN(parseFloat(row[11])) && !isNaN(parseFloat(row[7]))) {
                rent_price_ratio["Office"] = [
                  [new Date(row[0]).getTime(), rounding(parseFloat(row[11]) / parseFloat(row[7]), 100)],
                ];
              }
              if (rent_price_ratio["Retail"]) {
                if (!isNaN(parseFloat(row[12])) && !isNaN(parseFloat(row[8])))
                  rent_price_ratio["Retail"].push([
                    new Date(row[0]).getTime(),
                    rounding(parseFloat(row[12]) / parseFloat(row[8]), 100),
                  ]);
              } else if (!isNaN(parseFloat(row[12])) && !isNaN(parseFloat(row[8]))) {
                rent_price_ratio["Retail"] = [
                  [new Date(row[0]).getTime(), rounding(parseFloat(row[12]) / parseFloat(row[8]), 100)],
                ];
              }
              if (rent_price_ratio["Flatted Factory"]) {
                if (!isNaN(parseFloat(row[13])) && !isNaN(parseFloat(row[9])))
                  rent_price_ratio["Flatted Factory"].push([
                    new Date(row[0]).getTime(),
                    rounding(parseFloat(row[13]) / parseFloat(row[9]), 100),
                  ]);
              } else if (!isNaN(parseFloat(row[13])) && !isNaN(parseFloat(row[9]))) {
                rent_price_ratio["Flatted Factory"] = [
                  [new Date(row[0]).getTime(), rounding(parseFloat(row[13]) / parseFloat(row[9]), 100)],
                ];
              }
              var sale_new = 0;
              if (price["# of Sale New_stacked"]) {
                if (!isNaN(parseFloat(row[14]))) {
                  price["# of Sale New_stacked"].push([new Date(row[0]).getTime(), parseFloat(row[14])]);
                  sale_new = parseFloat(row[14]);
                }
              } else if (!isNaN(parseFloat(row[14]))) {
                price["# of Sale New_stacked"] = [[new Date(row[0]).getTime(), parseFloat(row[14])]];
                sale_new = parseFloat(row[14]);
              }
              var sale_used = 0;
              if (price["# of Sale Used_stacked"]) {
                if (!isNaN(parseFloat(row[15]))) {
                  price["# of Sale Used_stacked"].push([new Date(row[0]).getTime(), parseFloat(row[15])]);
                  sale_used = parseFloat(row[15]);
                }
              } else if (!isNaN(parseFloat(row[15]))) {
                price["# of Sale Used_stacked"] = [[new Date(row[0]).getTime(), parseFloat(row[15])]];
                sale_used = parseFloat(row[15]);
              }
              if (price["# of Sale Residential_column"]) {
                price["# of Sale Residential_column"].push([new Date(row[0]).getTime(), sale_new + sale_used]);
              } else {
                price["# of Sale Residential_column"] = [[new Date(row[0]).getTime(), sale_new + sale_used]];
              }
              if (price["# of Sale Office_column"]) {
                if (!isNaN(parseFloat(row[16])))
                  price["# of Sale Office_column"].push([new Date(row[0]).getTime(), parseFloat(row[16])]);
              } else if (!isNaN(parseFloat(row[16]))) {
                price["# of Sale Office_column"] = [[new Date(row[0]).getTime(), parseFloat(row[16])]];
              }
              if (price["# of Sale Commercial_column"]) {
                if (!isNaN(parseFloat(row[17])))
                  price["# of Sale Commercial_column"].push([new Date(row[0]).getTime(), parseFloat(row[17])]);
              } else if (!isNaN(parseFloat(row[17]))) {
                price["# of Sale Commercial_column"] = [[new Date(row[0]).getTime(), parseFloat(row[17])]];
              }
              if (price["# of Sale Flatted Factory_column"]) {
                if (!isNaN(parseFloat(row[18])))
                  price["# of Sale Flatted Factory_column"].push([new Date(row[0]).getTime(), parseFloat(row[18])]);
              } else if (!isNaN(parseFloat(row[18]))) {
                price["# of Sale Flatted Factory_column"] = [[new Date(row[0]).getTime(), parseFloat(row[18])]];
              }
            }
          }
          if (r_c_v_t["Residential"]) {
            if (r_c_v_t["Completion_column"])
              if (
                r_c_v_t["Completion_column"][r_c_v_t["Completion_column"].length - 1][0] >
                r_c_v_t["Residential"][r_c_v_t["Residential"].length - 1][0]
              )
                r_c_v_t["Completion_column"][r_c_v_t["Completion_column"].length - 1][0] =
                  r_c_v_t["Residential"][r_c_v_t["Residential"].length - 1][0];
            if (r_c_v_t["Vacancy %_column_newY"])
              if (
                r_c_v_t["Vacancy %_column_newY"][r_c_v_t["Vacancy %_column_newY"].length - 1][0] >
                r_c_v_t["Residential"][r_c_v_t["Residential"].length - 1][0]
              )
                r_c_v_t["Vacancy %_column_newY"][r_c_v_t["Vacancy %_column_newY"].length - 1][0] =
                  r_c_v_t["Residential"][r_c_v_t["Residential"].length - 1][0];
            if (r_c_v_t["Takeup_column"])
              if (
                r_c_v_t["Takeup_column"][r_c_v_t["Takeup_column"].length - 1][0] >
                r_c_v_t["Residential"][r_c_v_t["Residential"].length - 1][0]
              )
                r_c_v_t["Takeup_column"][r_c_v_t["Takeup_column"].length - 1][0] =
                  r_c_v_t["Residential"][r_c_v_t["Residential"].length - 1][0];
          }
          var browserwidth = document.documentElement.clientWidth || document.body.clientWidth || window.innerWidth;
          var creditY_extra = 3;
          if (browserwidth <= 576) creditY_extra = 20;
          highstock(
            "chartcontainerG1",
            price,
            ["Residential", "A", "B", "C", "D", "E", "# of Sale Used_stacked", "# of Sale New_stacked"],
            "Hong Kong Residential Price Indices by Class",
            HKpropertySubtitle,
            "Index Value",
            "# of Sale",
            null,
            null,
            "day",
            6,
            "line",
            1,
            creditY + creditY_extra,
            null,
            "linear",
            true,
            false,
            "close",
            Infinity,
            true,
            false,
            [
              { type: "ytd", text: "YTD" },
              { type: "year", count: 1, text: "1y" },
              { type: "year", count: 5, text: "5y" },
              { type: "year", count: 10, text: "10y" },
              { type: "year", count: 20, text: "20y" },
              { type: "year", count: 30, text: "30y" },
              { type: "all", text: "All" },
            ],
          );
          renderedChartIds.add("chartcontainerG1");
          lazyRenderChart("chartcontainerG2", function () {
            highstock(
              "chartcontainerG2",
              price,
              [
                "Residential",
                "Office",
                "Retail",
                "Flatted Factory",
                "# of Sale Residential_column",
                "# of Sale Office_column",
                "# of Sale Commercial_column",
                "# of Sale Flatted Factory_column",
              ],
              "Hong Kong Property Price Indices by Type",
              HKpropertySubtitle,
              "Index Value",
              "# of Sale",
              null,
              null,
              "day",
              6,
              "line",
              1,
              creditY + creditY_extra,
              null,
              "linear",
              true,
              false,
              "close",
              Infinity,
              true,
              false,
              [
                { type: "ytd", text: "YTD" },
                { type: "year", count: 1, text: "1y" },
                { type: "year", count: 5, text: "5y" },
                { type: "year", count: 10, text: "10y" },
                { type: "year", count: 20, text: "20y" },
                { type: "year", count: 30, text: "30y" },
                { type: "all", text: "All" },
              ],
            );
          });
          lazyRenderChart("chartcontainerG3", function () {
            highstock(
              "chartcontainerG3",
              rent,
              ["Residential", "Office", "Retail", "Flatted Factory"],
              "Hong Kong Property Rental Indices by Type",
              HKpropertySubtitle,
              "Index Value",
              "",
              null,
              null,
              "day",
              6,
              "line",
              1,
              creditY + creditY_extra,
              null,
              "linear",
              true,
              false,
              "close",
              Infinity,
              true,
              false,
              [
                { type: "ytd", text: "YTD" },
                { type: "year", count: 1, text: "1y" },
                { type: "year", count: 5, text: "5y" },
                { type: "year", count: 10, text: "10y" },
                { type: "year", count: 20, text: "20y" },
                { type: "year", count: 30, text: "30y" },
                { type: "all", text: "All" },
              ],
            );
          });
          lazyRenderChart("chartcontainerG4", function () {
            highstock(
              "chartcontainerG4",
              rent_price_ratio,
              ["Residential", "Office", "Retail", "Flatted Factory"],
              "Hong Kong Property Rent / Price Ratio by Type",
              HKpropertySubtitle,
              "Rent / Price Ratio",
              "",
              null,
              null,
              "day",
              6,
              "line",
              1,
              creditY + creditY_extra,
              null,
              "linear",
              true,
              false,
              "close",
              Infinity,
              true,
              false,
              [
                { type: "ytd", text: "YTD" },
                { type: "year", count: 1, text: "1y" },
                { type: "year", count: 5, text: "5y" },
                { type: "year", count: 10, text: "10y" },
                { type: "year", count: 20, text: "20y" },
                { type: "year", count: 30, text: "30y" },
                { type: "all", text: "All" },
              ],
            );
          });
          lazyRenderChart("chartcontainerG5", function () {
            highstock(
              "chartcontainerG5",
              r_c_v_t,
              ["Residential", "Completion_column", "Takeup_column", "Vacancy %_column_newY"],
              "Hong Kong Residential Price, Completion, Takeup, Vacancy",
              HKpropertySubtitle,
              "Index Value",
              "# of Unit",
              null,
              null,
              "month",
              6,
              "line",
              1,
              creditY + creditY_extra,
              null,
              "linear",
              true,
            );
          });
        },
      });
    } else if (chartcontainer == "chartcontainerH1") {
      var dict = new Object();
      $.ajax({
        url: "db_SurpriseIndex_get.php?data=" + country,
        success: function (result) {
          var jsonObject = result.split(/\r?\n|\r/);
          for (var i = 0; i < jsonObject.length; i++) {
            var row = jsonObject[i].split(",");
            if (row.length == 3) {
              if (row[0] == "U" || row[0] == "C") {
                if (dict[country + " Econ Surprise Index"]) {
                  dict[country + " Econ Surprise Index"].push([
                    new Date(datedecrypt(row[1])).getTime(),
                    parseFloat(row[2]) / 100,
                  ]);
                } else {
                  dict[country + " Econ Surprise Index"] = [
                    [new Date(datedecrypt(row[1])).getTime(), parseFloat(row[2]) / 100],
                  ];
                }
              } else if (row[0] == "S" || row[0] == "1") {
                if (dict[indexname]) {
                  dict[indexname].push([new Date(datedecrypt(row[1])).getTime(), parseFloat(row[2])]);
                } else {
                  dict[indexname] = [[new Date(datedecrypt(row[1])).getTime(), parseFloat(row[2])]];
                }
              }
            }
          }
          for (var i = 12; i < dict[indexname].length; i++) {
            if (dict[indexname + " QoQ %"]) {
              dict[indexname + " QoQ %"].push([
                dict[indexname][i][0],
                rounding((dict[indexname][i][1] / dict[indexname][i - 12][1] - 1) * 100, 10),
              ]);
            } else {
              dict[indexname + " QoQ %"] = [
                [dict[indexname][i][0], rounding((dict[indexname][i][1] / dict[indexname][i - 12][1] - 1) * 100, 10)],
              ];
            }
          }
          if (dict[indexname][0][0] < dict[country + " Econ Surprise Index"][0][0]) {
            while (dict[indexname][0][0] < dict[country + " Econ Surprise Index"][0][0]) {
              dict[indexname].shift();
            }
          } else if (dict[indexname][0][0] > dict[country + " Econ Surprise Index"][0][0]) {
            while (dict[indexname][0][0] > dict[country + " Econ Surprise Index"][0][0]) {
              dict[country + " Econ Surprise Index"].shift();
            }
          }
          if (dict[indexname + " QoQ %"][0][0] < dict[country + " Econ Surprise Index"][0][0]) {
            while (dict[indexname + " QoQ %"][0][0] < dict[country + " Econ Surprise Index"][0][0]) {
              dict[indexname + " QoQ %"].shift();
            }
          } else if (dict[indexname + " QoQ %"][0][0] > dict[country + " Econ Surprise Index"][0][0]) {
            while (dict[indexname + " QoQ %"][0][0] > dict[country + " Econ Surprise Index"][0][0]) {
              dict[country + " Econ Surprise Index"].shift();
            }
          }
          var browserwidth = document.documentElement.clientWidth || document.body.clientWidth || window.innerWidth;
          var creditY_extra = 3;
          var rangeSelected = 6;
          if (browserwidth <= 576) {
            creditY_extra = 20;
            rangeSelected = 5;
          }
          Highcharts.setOptions({ lang: { thousandsSep: "," } });
          Highcharts.SVGRenderer.prototype.symbols.customcircle = function (x, y, w, h) {
            var r = 8;
            return ["M", 0, 9, "m", -r, 0, "a", r, r, 0, 1, 0, 2 * r, 0, "a", r, r, 0, 1, 0, -2 * r, 0];
          };
          if (Highcharts.VMLRenderer) {
            Highcharts.VMLRenderer.prototype.symbols.customcircle =
              Highcharts.SVGRenderer.prototype.symbols.customcircle;
          }
          Highcharts.stockChart("chartcontainerH1", {
            rangeSelector: {
              selected: rangeSelected,
              buttons: [
                { type: "month", count: 6, text: "6m" },
                { type: "ytd", text: "YTD" },
                { type: "year", count: 1, text: "1y" },
                { type: "year", count: 2, text: "2y" },
                { type: "year", count: 3, text: "3y" },
                { type: "year", count: 8, text: "8y" },
                { type: "all", text: "All" },
              ],
            },
            title: {
              text: country + " Econ Surprise vs " + indexname + " QoQ Performance",
              style: { fontSize: "16px" },
            },
            credits: {
              enabled: true,
              text: "360MiQ.com",
              href: "",
              style: { fontSize: "11px", cursor: "arrow" },
              position: { align: "left", x: 50, y: -686 + creditY_extra },
            },
            chart: { style: { fontFamily: "Montserrat" } },
            plotOptions: { series: { states: { inactive: { opacity: 1 } }, dataGrouping: { enabled: false } } },
            subtitle: { text: "" },
            yAxis: [
              {
                crosshair: true,
                endOnTick: false,
                startOnTick: false,
                showLastLabel: true,
                tickPositioner: function () {
                  const positions = [
                    Math.round((Math.round(this.dataMax) + Math.round(this.dataMin)) / 200) * 100,
                    Math.round(this.dataMax / 100) * 100,
                    Math.round(this.dataMin / 100) * 100,
                  ];
                  return positions;
                },
                labels: {
                  y: 5,
                  align: "left",
                  reserveSpace: true,
                  style: { color: new Highcharts.Color(Highcharts.getOptions().colors[0]).setOpacity(1).get() },
                },
                title: {
                  text: indexname,
                  style: { color: new Highcharts.Color(Highcharts.getOptions().colors[0]).setOpacity(1).get() },
                },
                height: "32%",
                lineWidth: 2,
                resize: { enabled: true },
              },
              {
                crosshair: true,
                endOnTick: false,
                startOnTick: false,
                showLastLabel: true,
                tickPositioner: function () {
                  const positions = [0, Math.round(this.dataMax / 5) * 5, Math.round(this.dataMin / 5) * 5];
                  return positions;
                },
                labels: { y: 5, align: "left", reserveSpace: true },
                title: {
                  text: indexname + " QoQ %",
                  style: { color: new Highcharts.Color(Highcharts.getOptions().colors[1]).setOpacity(1).get() },
                },
                top: "33%",
                height: "32%",
                offset: 0,
                lineWidth: 2,
                plotLines: [{ color: "#eaeaea", value: 0, width: 4 }],
              },
              {
                crosshair: true,
                endOnTick: false,
                startOnTick: false,
                showLastLabel: true,
                tickPositioner: function () {
                  const positions = [0, Math.round(this.dataMax / 5) * 5, Math.round(this.dataMin / 5) * 5];
                  return positions;
                },
                labels: { y: 5, align: "left", reserveSpace: true, style: { color: "green" } },
                title: { text: country + " Econ Surpise Index", style: { color: "green" } },
                top: "66.3%",
                height: "32%",
                offset: 0,
                lineWidth: 2,
                plotLines: [{ color: "#eaeaea", value: 0, width: 4 }],
              },
            ],
            tooltip: {
              enabled: true,
              shared: true,
              split: false,
              useHTML: true,
              xDateFormat: "%A, %b %e, %Y",
              formatter: function (tooltip) {
                return '<span style="font-size:10px">' + Highcharts.dateFormat("%A, %b %e, %Y", this.x) + "</span>";
              },
            },
            legend: {
              enabled: true,
              labelFormatter: function () {
                return '<span style="color:' + this.color + '">' + this.name + "</span>";
              },
            },
            navigator: {
              yAxis: { type: "logarithmic" },
              outlineWidth: 1,
              maskFill:
                document.documentElement.getAttribute("data-theme") === "dark"
                  ? "rgba(0,0,0,0.35)"
                  : "rgba(0, 0, 0, 0.15)",
              handles: {
                backgroundColor: document.documentElement.getAttribute("data-theme") === "dark" ? "#2a2a3e" : "#eee",
                borderColor: document.documentElement.getAttribute("data-theme") === "dark" ? "#555" : "#777",
                symbols: ["customcircle", "customcircle"],
              },
              series: {
                shadow: false,
                type: "areaspline",
                lineColor: "rgba(0, 128, 255, 0.5)",
                fillColor: {
                  linearGradient: { x1: 0, y1: 0, x2: 0, y2: 1 },
                  stops: [
                    [0, "rgba(0, 128, 255, 0.5)"],
                    [1, "rgba(0, 255, 255, 0.1)"],
                  ],
                },
              },
            },
            series: [
              {
                type: "line",
                name: indexname,
                id: "index",
                zIndex: 2,
                data: dict[indexname],
                lineWidth: 3,
                shadow: true,
              },
              {
                type: "line",
                name: indexname + " QoQ %",
                id: "QoQ",
                zIndex: 2,
                data: dict[indexname + " QoQ %"],
                yAxis: 1,
              },
              {
                type: "line",
                name: country + " Econ Surprise Index",
                id: "surprise",
                data: dict[country + " Econ Surprise Index"],
                yAxis: 2,
                color: "green",
              },
            ],
          });
        },
      });
      if (country != "US") return;
      document.getElementById("fear_greed").style.display = "";
      var dict1 = new Object();
      $.ajax({
        url: "db_SurpriseIndex_get.php?data=US_Fear",
        success: function (result) {
          var jsonObject = result.split(/\r?\n|\r/);
          for (var i = 0; i < jsonObject.length; i++) {
            var row = jsonObject[i].split(",");
            if (row.length == 3) {
              if (row[0] == "F") {
                if (dict1[country + " Fear and Greed Index"]) {
                  dict1[country + " Fear and Greed Index"].push([
                    new Date(datedecrypt(row[1])).getTime(),
                    parseFloat(row[2]) / 100,
                  ]);
                } else {
                  dict1[country + " Fear and Greed Index"] = [
                    [new Date(datedecrypt(row[1])).getTime(), parseFloat(row[2]) / 100],
                  ];
                }
              } else if (row[0] == "S") {
                if (dict1[indexname]) {
                  dict1[indexname].push([new Date(datedecrypt(row[1])).getTime(), parseFloat(row[2])]);
                } else {
                  dict1[indexname] = [[new Date(datedecrypt(row[1])).getTime(), parseFloat(row[2])]];
                }
              }
            }
          }
          if (dict1[indexname][0][0] < dict1[country + " Fear and Greed Index"][0][0]) {
            while (dict1[indexname][0][0] < dict1[country + " Fear and Greed Index"][0][0]) {
              dict1[indexname].shift();
            }
          } else if (dict1[indexname][0][0] > dict1[country + " Fear and Greed Index"][0][0]) {
            while (dict1[indexname][0][0] > dict1[country + " Fear and Greed Index"][0][0]) {
              dict1[country + " Econ Surprise Index"].shift();
            }
          }
          var browserwidth = document.documentElement.clientWidth || document.body.clientWidth || window.innerWidth;
          var creditY_extra = 3;
          var rangeSelected = 6;
          if (browserwidth <= 576) {
            creditY_extra = 20;
            rangeSelected = 5;
          }
          Highcharts.setOptions({ lang: { thousandsSep: "," } });
          Highcharts.SVGRenderer.prototype.symbols.customcircle = function (x, y, w, h) {
            var r = 8;
            return ["M", 0, 9, "m", -r, 0, "a", r, r, 0, 1, 0, 2 * r, 0, "a", r, r, 0, 1, 0, -2 * r, 0];
          };
          if (Highcharts.VMLRenderer) {
            Highcharts.VMLRenderer.prototype.symbols.customcircle =
              Highcharts.SVGRenderer.prototype.symbols.customcircle;
          }
          Highcharts.stockChart("chartcontainerH2", {
            rangeSelector: {
              selected: rangeSelected,
              buttons: [
                { type: "month", count: 6, text: "6m" },
                { type: "ytd", text: "YTD" },
                { type: "year", count: 1, text: "1y" },
                { type: "year", count: 2, text: "2y" },
                { type: "year", count: 3, text: "3y" },
                { type: "year", count: 8, text: "8y" },
                { type: "all", text: "All" },
              ],
            },
            title: { text: country + " Stock Fear and Greed", style: { fontSize: "16px" } },
            credits: {
              enabled: true,
              text: "360MiQ.com",
              href: "",
              style: { fontSize: "11px", cursor: "arrow" },
              position: { align: "left", x: 50, y: -586 + creditY_extra },
            },
            chart: { style: { fontFamily: "Montserrat" } },
            plotOptions: { series: { states: { inactive: { opacity: 1 } }, dataGrouping: { enabled: false } } },
            subtitle: { text: "" },
            yAxis: [
              {
                crosshair: true,
                endOnTick: false,
                startOnTick: false,
                showLastLabel: true,
                tickPositioner: function () {
                  const positions = [
                    Math.round((Math.round(this.dataMax) + Math.round(this.dataMin)) / 200) * 100,
                    Math.round(this.dataMax / 100) * 100,
                    Math.round(this.dataMin / 100) * 100,
                  ];
                  return positions;
                },
                labels: {
                  y: 5,
                  align: "left",
                  reserveSpace: true,
                  style: { color: new Highcharts.Color(Highcharts.getOptions().colors[0]).setOpacity(1).get() },
                },
                title: {
                  text: indexname,
                  style: { color: new Highcharts.Color(Highcharts.getOptions().colors[0]).setOpacity(1).get() },
                },
                height: "49.2%",
                lineWidth: 2,
                resize: { enabled: true },
              },
              {
                min: 0,
                max: 10,
                plotBands: [
                  {
                    from: 0,
                    to: 2.5,
                    color: "rgb(255,0,0,0.2)",
                    label: { text: "Extreme Fear", align: "left", style: { fontWeight: "bold", color: "grey" } },
                  },
                  {
                    from: 2.5,
                    to: 4.5,
                    color: "rgb(255,165,0,0.2)",
                    label: { text: "Fear", align: "left", style: { fontWeight: "bold", color: "grey" } },
                  },
                  {
                    from: 4.5,
                    to: 5.5,
                    color: "rgb(255,255,0,0.2)",
                    label: { text: "Neutral", align: "left", style: { fontWeight: "bold", color: "grey" } },
                  },
                  {
                    from: 5.5,
                    to: 7.5,
                    color: "rgb(0,128,0,0.2)",
                    label: { text: "Greed", align: "left", style: { fontWeight: "bold", color: "grey" } },
                  },
                  {
                    from: 7.5,
                    to: 10,
                    color: "rgb(0,0,255,0.2)",
                    label: { text: "Extreme Greed", align: "left", style: { fontWeight: "bold", color: "grey" } },
                  },
                ],
                crosshair: true,
                endOnTick: false,
                startOnTick: false,
                showLastLabel: true,
                tickPositioner: function () {
                  const positions = [0, Math.round(this.dataMax / 5) * 5, Math.round(this.dataMin / 5) * 5];
                  return positions;
                },
                labels: { y: 5, align: "left", reserveSpace: true, style: { color: "green" } },
                title: { text: country + " Fear and Greed Index", style: { color: "green" } },
                top: "50.8%",
                height: "49.2%",
                offset: 0,
                lineWidth: 2,
              },
            ],
            tooltip: {
              enabled: true,
              shared: true,
              split: false,
              useHTML: true,
              xDateFormat: "%A, %b %e, %Y",
              formatter: function (tooltip) {
                return '<span style="font-size:10px">' + Highcharts.dateFormat("%A, %b %e, %Y", this.x) + "</span>";
              },
            },
            legend: {
              enabled: true,
              labelFormatter: function () {
                return '<span style="color:' + this.color + '">' + this.name + "</span>";
              },
            },
            navigator: {
              yAxis: { type: "logarithmic" },
              outlineWidth: 1,
              maskFill:
                document.documentElement.getAttribute("data-theme") === "dark"
                  ? "rgba(0,0,0,0.35)"
                  : "rgba(0, 0, 0, 0.15)",
              handles: {
                backgroundColor: document.documentElement.getAttribute("data-theme") === "dark" ? "#2a2a3e" : "#eee",
                borderColor: document.documentElement.getAttribute("data-theme") === "dark" ? "#555" : "#777",
                symbols: ["customcircle", "customcircle"],
              },
              series: {
                shadow: false,
                type: "areaspline",
                lineColor: "rgba(0, 128, 255, 0.5)",
                fillColor: {
                  linearGradient: { x1: 0, y1: 0, x2: 0, y2: 1 },
                  stops: [
                    [0, "rgba(0, 128, 255, 0.5)"],
                    [1, "rgba(0, 255, 255, 0.1)"],
                  ],
                },
              },
            },
            series: [
              {
                type: "line",
                name: indexname,
                id: "index",
                zIndex: 2,
                data: dict1[indexname],
                lineWidth: 3,
                shadow: true,
              },
              {
                type: "line",
                name: country + " Fear and Greed Index",
                id: "surprise",
                data: dict1[country + " Fear and Greed Index"],
                yAxis: 1,
                color: "green",
              },
            ],
          });
        },
      });
    } else if (chartcontainer == "chartcontainerI1") {
      var isLoadedSuccessfully = false;
      var dict = new Object();
      $.ajax({
        url: "db_index_get.php?data=1700",
        success: function (result) {
          var indexname = "DJI";
          var jsonObject = result.split(/\r?\n|\r/);
          for (var i = 0; i < jsonObject.length; i++) {
            var row = jsonObject[i].split(",");
            if (row.length == 2) {
              row[1] /= 1;
              row[0] = row[0].substr(0, 4) + "-" + row[0].substr(4, 2) + "-" + row[0].substr(6, 2);
              if (dict[indexname]) {
                dict[indexname].push([new Date(row[0]).getTime(), row[1]]);
                if (dict["Monthly Return %"])
                  dict["Monthly Return %"].push([
                    new Date(row[0]).getTime(),
                    rounding((row[1] / dict[indexname][dict[indexname].length - 2][1] - 1) * 100, 100),
                  ]);
                else
                  dict["Monthly Return %"] = [
                    [
                      new Date(row[0]).getTime(),
                      rounding((row[1] / dict[indexname][dict[indexname].length - 2][1] - 1) * 100, 100),
                    ],
                  ];
              } else {
                dict[indexname] = [[new Date(row[0]).getTime(), row[1]]];
              }
            }
          }
          dict[indexname + " Monthly"] = dict[indexname];
          dict[indexname + " Yearly"] = dataCompression_yearly(dict[indexname]);
          for (i = 1; i < dict[indexname + " Yearly"].length; i++) {
            if (dict["Yearly Return %"])
              dict["Yearly Return %"].push([
                dict[indexname + " Yearly"][i][0],
                rounding((dict[indexname + " Yearly"][i][1] / dict[indexname + " Yearly"][i - 1][1] - 1) * 100, 100),
              ]);
            else
              dict["Yearly Return %"] = [
                [
                  dict[indexname + " Yearly"][i][0],
                  rounding((dict[indexname + " Yearly"][i][1] / dict[indexname + " Yearly"][i - 1][1] - 1) * 100, 100),
                ],
              ];
          }
          delete dict[indexname];
          var browserwidth = document.documentElement.clientWidth || document.body.clientWidth || window.innerWidth;
          var rangeselector = 4;
          if (browserwidth >= 768) rangeselector = 5;
          var yearsCount =
            new Date(dict[indexname + " Monthly"][dict[indexname + " Monthly"].length - 1][0]).getYear() -
            new Date(dict[indexname + " Monthly"][0][0]).getYear();
          document.getElementById("uslength").innerHTML = yearsCount.toString().endsWith("0")
            ? yearsCount + " "
            : Math.floor(yearsCount / 10) * 10 + "+ ";
          highstock(
            "chartcontainerI1",
            dict,
            [indexname + " Monthly", "Monthly Return %"],
            "DJI Index (Monthly Return %)",
            "Merging with pre-February 1885 UK data",
            "DJI",
            "Monthly Return %",
            null,
            null,
            "day",
            rangeselector,
            "column",
            1,
            creditY + 2,
            null,
            "logarithmic",
            false,
            true,
            "close",
            Infinity,
            false,
            "US",
            [
              { type: "ytd", text: "YTD" },
              { type: "year", count: 1, text: "1y" },
              { type: "year", count: 5, text: "5y" },
              { type: "year", count: 10, text: "10y" },
              { type: "year", count: 20, text: "20y" },
              { type: "year", count: 30, text: "30y" },
              { type: "all", text: "All" },
            ],
          );
          document.getElementById("monthlyReturnComment1700").innerHTML = returnComment(
            "DJI",
            dict[indexname + " Monthly"],
            dict["Monthly Return %"],
            "months",
          );
          highstock(
            "chartcontainerI2",
            dict,
            [indexname + " Yearly", "Yearly Return %"],
            "DJI Index (Yearly Return %)",
            "Merging with pre-February 1885 UK data",
            "DJI",
            "Yearly Return %",
            null,
            null,
            "day",
            rangeselector + 1,
            "column",
            1,
            creditY + 2,
            null,
            "logarithmic",
            false,
            true,
            "close",
            Infinity,
            false,
            "US",
            [
              { type: "year", count: 5, text: "5y" },
              { type: "year", count: 10, text: "10y" },
              { type: "year", count: 25, text: "25y" },
              { type: "year", count: 50, text: "50y" },
              { type: "year", count: 100, text: "100y" },
              { type: "year", count: 150, text: "150y" },
              { type: "all", text: "All" },
            ],
          );
          document.getElementById("yearlyReturnComment1700").innerHTML = returnComment(
            "DJI",
            dict[indexname + " Yearly"],
            dict["Yearly Return %"],
            "years",
          );
          $(window).scroll(function () {
            if (!isLoadedSuccessfully && $(window).scrollTop() > ($(document).height() - $(window).height()) * 0.1) {
              seasonality(
                "",
                dict,
                "DJI",
                "#monthlytable1700",
                "#slider1700",
                "monthlytabletitle1700",
                "chartcontainerSeasonality1700",
                dict[indexname + " Monthly"][0][1],
              );
              isLoadedSuccessfully = true;
            }
          });
        },
      });
    } else if (chartcontainer == "chartcontainerJ1") {
      var isLoadedSuccessfully = false;
      var dict = new Object();
      $.ajax({
        url: "db_index_get.php?data=1841",
        success: function (result) {
          var indexname = "HSI";
          var jsonObject = result.split(/\r?\n|\r/);
          for (var i = 0; i < jsonObject.length; i++) {
            var row = jsonObject[i].split(",");
            if (row.length == 2) {
              row[1] /= 1;
              row[0] = row[0].substr(0, 4) + "-" + row[0].substr(4, 2) + "-" + row[0].substr(6, 2);
              if (dict[indexname]) {
                dict[indexname].push([new Date(row[0]).getTime(), row[1]]);
                if (dict["Monthly Return %"])
                  dict["Monthly Return %"].push([
                    new Date(row[0]).getTime(),
                    rounding((row[1] / dict[indexname][dict[indexname].length - 2][1] - 1) * 100, 100),
                  ]);
                else
                  dict["Monthly Return %"] = [
                    [
                      new Date(row[0]).getTime(),
                      rounding((row[1] / dict[indexname][dict[indexname].length - 2][1] - 1) * 100, 100),
                    ],
                  ];
              } else {
                dict[indexname] = [[new Date(row[0]).getTime(), row[1]]];
              }
            }
          }
          dict[indexname + " Monthly"] = dict[indexname];
          dict[indexname + " Yearly"] = dataCompression_yearly(dict[indexname]);
          for (i = 1; i < dict[indexname + " Yearly"].length; i++) {
            if (dict["Yearly Return %"])
              dict["Yearly Return %"].push([
                dict[indexname + " Yearly"][i][0],
                rounding((dict[indexname + " Yearly"][i][1] / dict[indexname + " Yearly"][i - 1][1] - 1) * 100, 100),
              ]);
            else
              dict["Yearly Return %"] = [
                [
                  dict[indexname + " Yearly"][i][0],
                  rounding((dict[indexname + " Yearly"][i][1] / dict[indexname + " Yearly"][i - 1][1] - 1) * 100, 100),
                ],
              ];
          }
          delete dict[indexname];
          var browserwidth = document.documentElement.clientWidth || document.body.clientWidth || window.innerWidth;
          var rangeselector = 4;
          if (browserwidth >= 768) rangeselector = 5;
          var yearsCount =
            new Date(dict[indexname + " Monthly"][dict[indexname + " Monthly"].length - 1][0]).getYear() -
            new Date(dict[indexname + " Monthly"][0][0]).getYear();
          document.getElementById("hklength").innerHTML = yearsCount.toString().endsWith("0")
            ? yearsCount + " "
            : Math.floor(yearsCount / 10) * 10 + "+ ";
          highstock(
            "chartcontainerJ1",
            dict,
            [indexname + " Monthly", "Monthly Return %"],
            indexname + " Index (Monthly Return %)",
            "Merging with pre-July 1964 HK & UK data",
            indexname,
            "Monthly Return %",
            null,
            null,
            "day",
            rangeselector,
            "column",
            1,
            creditY + 2,
            null,
            "logarithmic",
            false,
            true,
            "close",
            Infinity,
            false,
            false,
            [
              { type: "ytd", text: "YTD" },
              { type: "year", count: 1, text: "1y" },
              { type: "year", count: 5, text: "5y" },
              { type: "year", count: 10, text: "10y" },
              { type: "year", count: 20, text: "20y" },
              { type: "year", count: 30, text: "30y" },
              { type: "all", text: "All" },
            ],
          );
          document.getElementById("monthlyReturnComment1841").innerHTML = returnComment(
            indexname,
            dict[indexname + " Monthly"],
            dict["Monthly Return %"],
            "months",
          );
          highstock(
            "chartcontainerJ2",
            dict,
            [indexname + " Yearly", "Yearly Return %"],
            indexname + " Index (Yearly Return %)",
            "Merging with pre-July 1964 HK & UK data",
            indexname,
            "Yearly Return %",
            null,
            null,
            "day",
            rangeselector + 1,
            "column",
            1,
            creditY + 2,
            null,
            "logarithmic",
            false,
            true,
            "close",
            Infinity,
            false,
            false,
            [
              { type: "year", count: 5, text: "5y" },
              { type: "year", count: 10, text: "10y" },
              { type: "year", count: 25, text: "25y" },
              { type: "year", count: 50, text: "50y" },
              { type: "year", count: 100, text: "100y" },
              { type: "year", count: 150, text: "150y" },
              { type: "all", text: "All" },
            ],
          );
          document.getElementById("yearlyReturnComment1841").innerHTML = returnComment(
            indexname,
            dict[indexname + " Yearly"],
            dict["Yearly Return %"],
            "years",
          );
          $(window).scroll(function () {
            if (!isLoadedSuccessfully && $(window).scrollTop() > ($(document).height() - $(window).height()) * 0.1) {
              seasonality(
                "",
                dict,
                indexname,
                "#monthlytable1841",
                "#slider1841",
                "monthlytabletitle1841",
                "chartcontainerSeasonality1841",
                dict[indexname + " Monthly"][0][1],
              );
              isLoadedSuccessfully = true;
            }
          });
        },
      });
    } else if (chartcontainer == "chartcontainerK1") {
      var isLoadedSuccessfully = false;
      var dict = new Object();
      $.ajax({
        url: "db_index_get.php?data=1920",
        success: function (result) {
          var indexname = "Gold Price";
          var jsonObject = result.split(/\r?\n|\r/);
          for (var i = 0; i < jsonObject.length; i++) {
            var row = jsonObject[i].split(",");
            if (row.length == 2) {
              row[1] /= 1;
              row[0] = row[0].substr(0, 4) + "-" + row[0].substr(4, 2) + "-" + row[0].substr(6, 2);
              if (dict[indexname]) {
                dict[indexname].push([new Date(row[0]).getTime(), row[1]]);
                if (dict["Daily Return %"])
                  dict["Daily Return %"].push([
                    new Date(row[0]).getTime(),
                    rounding((row[1] / dict[indexname][dict[indexname].length - 2][1] - 1) * 100, 100),
                  ]);
                else
                  dict["Daily Return %"] = [
                    [
                      new Date(row[0]).getTime(),
                      rounding((row[1] / dict[indexname][dict[indexname].length - 2][1] - 1) * 100, 100),
                    ],
                  ];
              } else {
                dict[indexname] = [[new Date(row[0]).getTime(), row[1]]];
              }
            }
          }
          dict[indexname + " Daily"] = dict[indexname];
          dict[indexname + " Weekly"] = dataCompression_weekly(dict[indexname]);
          for (i = 1; i < dict[indexname + " Weekly"].length; i++) {
            if (dict["Weekly Return %"])
              dict["Weekly Return %"].push([
                dict[indexname + " Weekly"][i][0],
                rounding((dict[indexname + " Weekly"][i][1] / dict[indexname + " Weekly"][i - 1][1] - 1) * 100, 100),
              ]);
            else
              dict["Weekly Return %"] = [
                [
                  dict[indexname + " Weekly"][i][0],
                  rounding((dict[indexname + " Weekly"][i][1] / dict[indexname + " Weekly"][i - 1][1] - 1) * 100, 100),
                ],
              ];
          }
          dict[indexname + " Monthly"] = dataCompression_monthly(dict[indexname]);
          for (i = 1; i < dict[indexname + " Monthly"].length; i++) {
            if (dict["Monthly Return %"])
              dict["Monthly Return %"].push([
                dict[indexname + " Monthly"][i][0],
                rounding((dict[indexname + " Monthly"][i][1] / dict[indexname + " Monthly"][i - 1][1] - 1) * 100, 100),
              ]);
            else
              dict["Monthly Return %"] = [
                [
                  dict[indexname + " Monthly"][i][0],
                  rounding(
                    (dict[indexname + " Monthly"][i][1] / dict[indexname + " Monthly"][i - 1][1] - 1) * 100,
                    100,
                  ),
                ],
              ];
          }
          dict[indexname + " Yearly"] = dataCompression_yearly(dict[indexname]);
          for (i = 1; i < dict[indexname + " Yearly"].length; i++) {
            if (dict["Yearly Return %"])
              dict["Yearly Return %"].push([
                dict[indexname + " Yearly"][i][0],
                rounding((dict[indexname + " Yearly"][i][1] / dict[indexname + " Yearly"][i - 1][1] - 1) * 100, 100),
              ]);
            else
              dict["Yearly Return %"] = [
                [
                  dict[indexname + " Yearly"][i][0],
                  rounding((dict[indexname + " Yearly"][i][1] / dict[indexname + " Yearly"][i - 1][1] - 1) * 100, 100),
                ],
              ];
          }
          delete dict[indexname];
          var browserwidth = document.documentElement.clientWidth || document.body.clientWidth || window.innerWidth;
          var rangeselector = 0;
          if (browserwidth > 576) rangeselector = 2;
          var yearsCount =
            new Date(dict[indexname + " Daily"][dict[indexname + " Daily"].length - 1][0]).getYear() -
            new Date(dict[indexname + " Daily"][0][0]).getYear();
          document.getElementById("goldlength").innerHTML = yearsCount.toString().endsWith("0")
            ? yearsCount + " "
            : Math.floor(yearsCount / 10) * 10 + "+ ";
          highstock(
            "chartcontainerK1",
            dict,
            [indexname + " Daily", "Daily Return %"],
            indexname + " (Daily Return %)",
            "",
            indexname,
            "Daily Return %",
            null,
            null,
            "day",
            rangeselector,
            "column",
            1,
            creditY + 2,
            null,
            "logarithmic",
            false,
            true,
            "close",
            Infinity,
            true,
            "GOLD",
            [
              { type: "month", count: 6, text: "6m" },
              { type: "ytd", text: "YTD" },
              { type: "year", count: 1, text: "1y" },
              { type: "year", count: 2, text: "2y" },
              { type: "year", count: 3, text: "3y" },
              { type: "year", count: 8, text: "8y" },
              { type: "all", text: "All" },
            ],
          );
          document.getElementById("dailyReturnComment1920").innerHTML = returnComment(
            indexname,
            dict[indexname + " Daily"],
            dict["Daily Return %"],
            "days",
          );
          highstock(
            "chartcontainerK2",
            dict,
            [indexname + " Weekly", "Weekly Return %"],
            indexname + " (Weekly Return %)",
            "",
            indexname,
            "Weekly Return %",
            null,
            null,
            "day",
            4,
            "column",
            1,
            creditY + 2,
            null,
            "logarithmic",
            false,
            true,
            "close",
            Infinity,
            true,
            "GOLD",
            [
              { type: "month", count: 6, text: "6m" },
              { type: "ytd", text: "YTD" },
              { type: "year", count: 1, text: "1y" },
              { type: "year", count: 2, text: "2y" },
              { type: "year", count: 3, text: "3y" },
              { type: "year", count: 8, text: "8y" },
              { type: "all", text: "All" },
            ],
          );
          document.getElementById("weeklyReturnComment1920").innerHTML = returnComment(
            indexname,
            dict[indexname + " Weekly"],
            dict["Weekly Return %"],
            "weeks",
          );
          highstock(
            "chartcontainerK3",
            dict,
            [indexname + " Monthly", "Monthly Return %"],
            indexname + " (Monthly Return %)",
            "",
            indexname,
            "Monthly Return %",
            null,
            null,
            "day",
            5,
            "column",
            1,
            creditY + 2,
            null,
            "logarithmic",
            false,
            true,
            "close",
            Infinity,
            true,
            "GOLD",
            [
              { type: "ytd", text: "YTD" },
              { type: "year", count: 1, text: "1y" },
              { type: "year", count: 5, text: "5y" },
              { type: "year", count: 10, text: "10y" },
              { type: "year", count: 20, text: "20y" },
              { type: "year", count: 30, text: "30y" },
              { type: "all", text: "All" },
            ],
          );
          document.getElementById("monthlyReturnComment1920").innerHTML = returnComment(
            indexname,
            dict[indexname + " Monthly"],
            dict["Monthly Return %"],
            "months",
          );
          highstock(
            "chartcontainerK4",
            dict,
            [indexname + " Yearly", "Yearly Return %"],
            indexname + " (Yearly Return %)",
            "",
            indexname,
            "Yearly Return %",
            null,
            null,
            "day",
            6,
            "column",
            1,
            creditY + 2,
            null,
            "logarithmic",
            false,
            true,
            "close",
            Infinity,
            true,
            "GOLD",
            [
              { type: "year", count: 5, text: "5y" },
              { type: "year", count: 10, text: "10y" },
              { type: "year", count: 25, text: "25y" },
              { type: "year", count: 50, text: "50y" },
              { type: "year", count: 100, text: "100y" },
              { type: "year", count: 150, text: "150y" },
              { type: "all", text: "All" },
            ],
          );
          document.getElementById("yearlyReturnComment1920").innerHTML = returnComment(
            indexname,
            dict[indexname + " Yearly"],
            dict["Yearly Return %"],
            "years",
          );
          $(window).scroll(function () {
            if (!isLoadedSuccessfully && $(window).scrollTop() > ($(document).height() - $(window).height()) * 0.1) {
              seasonality(
                "chartcontainerYearlyTrend1920",
                dict,
                indexname,
                "#monthlytable1920",
                "#slider1920",
                "monthlytabletitle1920",
                "chartcontainerSeasonality1920",
                dict[indexname + " Daily"][0][1],
                dict[indexname + " Daily"],
              );
              isLoadedSuccessfully = true;
            }
          });
        },
      });
    } else if (chartcontainer == "chartcontainerC2") {
      var tmpname = data.toUpperCase();
      var indextmpname = "HS";
      var isMobile = window.mobileAndTabletcheck();
      var sectorDict = new Object();
      var indexconstituent = "HSI + HSCEI + HSTECH Constituents";
      anychart.data.loadJsonFile("db_treemap_index_get.php?data=" + tmpname, function (data) {
        var longperiod = 200;
        if (exchangeName == "Hong Kong" || exchangeName == "Shanghai" || exchangeName == "Shenzhen") longperiod = 250;
        data[0].product = data[0].product.replace(exchangeName, indexconstituent);
        var subtitle = data[0].product;
        var dd = bubbleData(data, sectorDict);
        const d1_movers = getTopBottom10Movers(dd.d1);
        const d5_movers = getTopBottom10Movers(dd.d5);
        const d20_movers = getTopBottom10Movers(dd.d20);
        renderMovers("moverA2", d1_movers, subtitle, indextmpname, "1 Day Performance");
        renderMovers("moverB2", d5_movers, subtitle, indextmpname, "5 Days Performance");
        renderMovers("moverC2", d20_movers, subtitle, indextmpname, "20 Days Performance");
        const dd_highlow = getTopBottom10HighLow(dd.hl250);
        const dd_MA50_long = getTopBottom10MA(dd.ma50_long);
        const dd_rsi = getTopBottom10HighLow(dd.rsi14w_d);
        renderMoversXY("highlowA2", dd_highlow, subtitle, indextmpname, "250-Day High & 250-Day Low");
        renderMoversXY(
          "MA50_LongB2",
          dd_MA50_long,
          subtitle,
          indextmpname,
          `MA${longperiod} & MA50`,
          `MA${longperiod}`,
        );
        renderMoversXY("RSIC2", dd_rsi, subtitle, indextmpname, "RSI Weekly & RSI Daily", "RSI");
        treemap(data, "treecontainerA2", 1, 1, sectorDict, isMobile, highlight);
        bubble(
          dd.d1,
          "bubblecontainerA2",
          1,
          "Stock Performance vs Relative Volume",
          subtitle,
          "1 Day",
          "1 Day Return %",
          "1-day Volume relative to 5-day Volume Avg",
          null,
          null,
          "x",
          true,
          true,
          null,
          null,
          true,
          1,
          0,
          highlight,
        );
        bubble(
          dd.hl250,
          "tabubblecontainerA2",
          1,
          "% From 250-Day High vs 250-Day Low",
          subtitle,
          "",
          "% Below 250-Day High",
          "% Above 250-Day Low",
          null,
          1,
          "",
          false,
          false,
          true,
          true,
          false,
          0,
          0,
          highlight,
        );
        setTimeout(function () {
          treemap(data, "treecontainerB2", 1, 5, sectorDict, isMobile, highlight);
          bubble(
            dd.d5,
            "bubblecontainerB2",
            1,
            "Stock Performance vs Relative Volume",
            subtitle,
            "5 Days",
            "5 Days Return %",
            "5-day Volume Avg relative to 20-day Volume Avg",
            null,
            null,
            "x",
            true,
            true,
            null,
            null,
            true,
            1,
            0,
            highlight,
          );
          bubble(
            dd.ma50_long,
            "tabubblecontainerB2",
            1,
            "% From MA" + longperiod + " vs MA50",
            subtitle,
            "",
            "% From MA" + longperiod,
            "% From MA50",
            null,
            null,
            "",
            false,
            true,
            true,
            true,
            true,
            0,
            0,
            highlight,
          );
        }, 100);
        setTimeout(function () {
          treemap(data, "treecontainerC2", 1, 20, sectorDict, isMobile, highlight);
          bubble(
            dd.d20,
            "bubblecontainerC2",
            1,
            "Stock Performance vs Relative Volume",
            subtitle,
            "20 Days",
            "20 Days Return %",
            "20-day Volume Avg relative to 60-day Volume Avg",
            null,
            null,
            "x",
            true,
            true,
            null,
            null,
            true,
            1,
            0,
            highlight,
          );
          bubble(
            dd.rsi14w_d,
            "tabubblecontainerC2",
            1,
            "RSI Weekly vs RSI Daily",
            subtitle,
            "",
            "RSI Weekly",
            "RSI Daily",
            null,
            null,
            "",
            false,
            false,
            false,
            false,
            true,
            50,
            50,
            highlight,
          );
        }, 100);
        var dataTop10 = dd.d1.slice(0, 10);
        codeStrSQL = "";
        var codeArray = [];
        for (var i = 0; i < dataTop10.length; i++) {
          codeStrSQL += dataTop10[i].code;
          if (i < dataTop10.length - 1) codeStrSQL += ",";
          codeArray.push(dataTop10[i].code);
        }
        var dict = new Object();
        var daydict = {
          0: "00",
          1: "01",
          2: "02",
          3: "03",
          4: "04",
          5: "05",
          6: "06",
          7: "07",
          8: "08",
          9: "09",
          A: "10",
          B: "11",
          C: "12",
          D: "13",
          E: "14",
          F: "15",
          G: "16",
          H: "17",
          I: "18",
          J: "19",
          K: "20",
          L: "21",
          M: "22",
          N: "23",
          O: "24",
          P: "25",
          Q: "26",
          R: "27",
          S: "28",
          T: "29",
          U: "30",
          V: "31",
        };
        var isIEX = 0;
        if (tmpname == "NYSE" || tmpname == "NASDAQ") isIEX = 1;
        $.ajax({
          url: "db_top10_get.php?data=" + encodeURIComponent(codeStrSQL) + "&isIEX=" + isIEX,
          success: function (result) {
            var jsonObject = result.split(/\r?\n|\r/);
            for (var i = 0; i < jsonObject.length; i++) {
              if ((jsonObject[i].match(/,/g) || []).length == 1) jsonObject[i] = "," + jsonObject[i];
              var row = jsonObject[i].split(",");
              if (row.length == 3) {
                if (row[1].length == 1)
                  row[1] =
                    previousDate.substring(0, 7) +
                    row[1].substring(0, row[1].length - 1) +
                    daydict[row[1].substring(row[1].length - 1)];
                else if (row[1].length == 3)
                  row[1] =
                    previousDate.substring(0, 5) +
                    row[1].substring(0, row[1].length - 1) +
                    daydict[row[1].substring(row[1].length - 1)];
                else if (row[1].length == 5)
                  row[1] = "20" + row[1].substring(0, row[1].length - 1) + daydict[row[1].substring(row[1].length - 1)];
                row[1] = row[1].replace("-", "");
              }
              if (row.length == 3) {
                if (row[0] != "") previousName = row[0];
                else row[0] = previousName;
                row[2] /= 1;
                row[1] = row[1].substr(0, 4) + "-" + row[1].substr(4, 2) + "-" + row[1].substr(6, 2);
                var previousDate = row[1];
                if (dict[row[0]]) {
                  dict[row[0]].push([new Date(row[1]).getTime(), row[2]]);
                } else {
                  dict[row[0]] = [[new Date(row[1]).getTime(), row[2]]];
                }
              }
            }
            dict["tmp"] = [[1, 1]];
            codeArray.push("tmp");
            var browserwidth = document.documentElement.clientWidth || document.body.clientWidth || window.innerWidth;
            var rangeselector = 4;
            var creditYoffset = 26;
            if (browserwidth > 576) {
              rangeselector = 6;
              creditYoffset = 0;
            }
            stockCompare(
              "top10container2",
              dict,
              codeArray,
              indexconstituent + " Top 10 Market Cap Stocks Performance",
              "",
              "Performance %",
              "",
              "day",
              rangeselector,
              -560 + creditYoffset,
              1,
              true,
              true,
              dataTop10,
            );
          },
        });
      });
    } else if (chartcontainer == "chartcontainerC3") {
      var tmpname = "NYSE";
      var indextmpname = "SP100";
      var isMobile = window.mobileAndTabletcheck();
      var sectorDict = new Object();
      var indexconstituent = "S&P 100 Constituents";
      anychart.data.loadJsonFile("db_treemap_index_get.php?data=" + tmpname, function (data) {
        var longperiod = 200;
        if (exchangeName == "Hong Kong" || exchangeName == "Shanghai" || exchangeName == "Shenzhen") longperiod = 250;
        data[0].product = data[0].product.replace("NYSE", indexconstituent);
        var subtitle = data[0].product;
        var dd = bubbleData(data, sectorDict);
        const d1_movers = getTopBottom10Movers(dd.d1);
        const d5_movers = getTopBottom10Movers(dd.d5);
        const d20_movers = getTopBottom10Movers(dd.d20);
        renderMovers("moverA3", d1_movers, subtitle, indextmpname, "1 Day Performance");
        renderMovers("moverB3", d5_movers, subtitle, indextmpname, "5 Days Performance");
        renderMovers("moverC3", d20_movers, subtitle, indextmpname, "20 Days Performance");
        const dd_highlow = getTopBottom10HighLow(dd.hl250);
        const dd_MA50_long = getTopBottom10MA(dd.ma50_long);
        const dd_rsi = getTopBottom10HighLow(dd.rsi14w_d);
        renderMoversXY("highlowA3", dd_highlow, subtitle, indextmpname, "250-Day High & 250-Day Low");
        renderMoversXY(
          "MA50_LongB3",
          dd_MA50_long,
          subtitle,
          indextmpname,
          `MA${longperiod} & MA50`,
          `MA${longperiod}`,
        );
        renderMoversXY("RSIC3", dd_rsi, subtitle, indextmpname, "RSI Weekly & RSI Daily", "RSI");
        treemap(data, "treecontainerA3", 1, 1, sectorDict, isMobile, highlight);
        bubble(
          dd.d1,
          "bubblecontainerA3",
          1,
          "Stock Performance vs Relative Volume",
          subtitle,
          "1 Day",
          "1 Day Return %",
          "1-day Volume relative to 5-day Volume Avg",
          null,
          null,
          "x",
          true,
          true,
          null,
          null,
          true,
          1,
          0,
          highlight,
        );
        bubble(
          dd.hl250,
          "tabubblecontainerA3",
          1,
          "% From 250-Day High vs 250-Day Low",
          subtitle,
          "",
          "% Below 250-Day High",
          "% Above 250-Day Low",
          null,
          1,
          "",
          false,
          false,
          true,
          true,
          false,
          0,
          0,
          highlight,
        );
        setTimeout(function () {
          treemap(data, "treecontainerB3", 1, 5, sectorDict, isMobile, highlight);
          bubble(
            dd.d5,
            "bubblecontainerB3",
            1,
            "Stock Performance vs Relative Volume",
            subtitle,
            "5 Days",
            "5 Days Return %",
            "5-day Volume Avg relative to 20-day Volume Avg",
            null,
            null,
            "x",
            true,
            true,
            null,
            null,
            true,
            1,
            0,
            highlight,
          );
          bubble(
            dd.ma50_long,
            "tabubblecontainerB3",
            1,
            "% From MA" + longperiod + " vs MA50",
            subtitle,
            "",
            "% From MA" + longperiod,
            "% From MA50",
            null,
            null,
            "",
            false,
            true,
            true,
            true,
            true,
            0,
            0,
            highlight,
          );
        }, 100);
        setTimeout(function () {
          treemap(data, "treecontainerC3", 1, 20, sectorDict, isMobile, highlight);
          bubble(
            dd.d20,
            "bubblecontainerC3",
            1,
            "Stock Performance vs Relative Volume",
            subtitle,
            "20 Days",
            "20 Days Return %",
            "20-day Volume Avg relative to 60-day Volume Avg",
            null,
            null,
            "x",
            true,
            true,
            null,
            null,
            true,
            1,
            0,
            highlight,
          );
          bubble(
            dd.rsi14w_d,
            "tabubblecontainerC3",
            1,
            "RSI Weekly vs RSI Daily",
            subtitle,
            "",
            "RSI Weekly",
            "RSI Daily",
            null,
            null,
            "",
            false,
            false,
            false,
            false,
            true,
            50,
            50,
            highlight,
          );
        }, 100);
        var dataTop10 = dd.d1.slice(0, 10);
        codeStrSQL = "";
        var codeArray = [];
        for (var i = 0; i < dataTop10.length; i++) {
          codeStrSQL += dataTop10[i].code;
          if (i < dataTop10.length - 1) codeStrSQL += ",";
          codeArray.push(dataTop10[i].code);
        }
        var dict = new Object();
        var daydict = {
          0: "00",
          1: "01",
          2: "02",
          3: "03",
          4: "04",
          5: "05",
          6: "06",
          7: "07",
          8: "08",
          9: "09",
          A: "10",
          B: "11",
          C: "12",
          D: "13",
          E: "14",
          F: "15",
          G: "16",
          H: "17",
          I: "18",
          J: "19",
          K: "20",
          L: "21",
          M: "22",
          N: "23",
          O: "24",
          P: "25",
          Q: "26",
          R: "27",
          S: "28",
          T: "29",
          U: "30",
          V: "31",
        };
        var isIEX = 0;
        if (tmpname == "NYSE" || tmpname == "NASDAQ") isIEX = 1;
        $.ajax({
          url: "db_top10_get.php?data=" + encodeURIComponent(codeStrSQL) + "&isIEX=" + isIEX,
          success: function (result) {
            var jsonObject = result.split(/\r?\n|\r/);
            for (var i = 0; i < jsonObject.length; i++) {
              if ((jsonObject[i].match(/,/g) || []).length == 1) jsonObject[i] = "," + jsonObject[i];
              var row = jsonObject[i].split(",");
              if (row.length == 3) {
                if (row[1].length == 1)
                  row[1] =
                    previousDate.substring(0, 7) +
                    row[1].substring(0, row[1].length - 1) +
                    daydict[row[1].substring(row[1].length - 1)];
                else if (row[1].length == 3)
                  row[1] =
                    previousDate.substring(0, 5) +
                    row[1].substring(0, row[1].length - 1) +
                    daydict[row[1].substring(row[1].length - 1)];
                else if (row[1].length == 5)
                  row[1] = "20" + row[1].substring(0, row[1].length - 1) + daydict[row[1].substring(row[1].length - 1)];
                row[1] = row[1].replace("-", "");
              }
              if (row.length == 3) {
                if (row[0] != "") previousName = row[0];
                else row[0] = previousName;
                row[2] /= 1;
                row[1] = row[1].substr(0, 4) + "-" + row[1].substr(4, 2) + "-" + row[1].substr(6, 2);
                var previousDate = row[1];
                if (dict[row[0]]) {
                  dict[row[0]].push([new Date(row[1]).getTime(), row[2]]);
                } else {
                  dict[row[0]] = [[new Date(row[1]).getTime(), row[2]]];
                }
              }
            }
            dict["tmp"] = [[1, 1]];
            codeArray.push("tmp");
            var browserwidth = document.documentElement.clientWidth || document.body.clientWidth || window.innerWidth;
            var rangeselector = 4;
            var creditYoffset = 26;
            if (browserwidth > 576) {
              rangeselector = 6;
              creditYoffset = 0;
            }
            stockCompare(
              "top10container3",
              dict,
              codeArray,
              indexconstituent + " Top 10 Market Cap Stocks Performance",
              "",
              "Performance %",
              "",
              "day",
              rangeselector,
              -560 + creditYoffset,
              1,
              true,
              true,
              dataTop10,
            );
          },
        });
      });
    } else if (chartcontainer == "chartcontainerC4") {
      var tmpname = "NASDAQ";
      var indextmpname = "NDX";
      var isMobile = window.mobileAndTabletcheck();
      var sectorDict = new Object();
      var indexconstituent = "Nasdaq 100 Constituents";
      anychart.data.loadJsonFile("db_treemap_index_get.php?data=" + tmpname, function (data) {
        var longperiod = 200;
        if (exchangeName == "Hong Kong" || exchangeName == "Shanghai" || exchangeName == "Shenzhen") longperiod = 250;
        data[0].product = data[0].product.replace("Nasdaq", indexconstituent);
        var subtitle = data[0].product;
        var dd = bubbleData(data, sectorDict);
        const d1_movers = getTopBottom10Movers(dd.d1);
        const d5_movers = getTopBottom10Movers(dd.d5);
        const d20_movers = getTopBottom10Movers(dd.d20);
        renderMovers("moverA4", d1_movers, subtitle, indextmpname, "1 Day Performance");
        renderMovers("moverB4", d5_movers, subtitle, indextmpname, "5 Days Performance");
        renderMovers("moverC4", d20_movers, subtitle, indextmpname, "20 Days Performance");
        const dd_highlow = getTopBottom10HighLow(dd.hl250);
        const dd_MA50_long = getTopBottom10MA(dd.ma50_long);
        const dd_rsi = getTopBottom10HighLow(dd.rsi14w_d);
        renderMoversXY("highlowA4", dd_highlow, subtitle, indextmpname, "250-Day High & 250-Day Low");
        renderMoversXY(
          "MA50_LongB4",
          dd_MA50_long,
          subtitle,
          indextmpname,
          `MA${longperiod} & MA50`,
          `MA${longperiod}`,
        );
        renderMoversXY("RSIC4", dd_rsi, subtitle, indextmpname, "RSI Weekly & RSI Daily", "RSI");
        treemap(data, "treecontainerA4", 1, 1, sectorDict, isMobile, highlight);
        bubble(
          dd.d1,
          "bubblecontainerA4",
          1,
          "Stock Performance vs Relative Volume",
          subtitle,
          "1 Day",
          "1 Day Return %",
          "1-day Volume relative to 5-day Volume Avg",
          null,
          null,
          "x",
          true,
          true,
          null,
          null,
          true,
          1,
          0,
          highlight,
        );
        bubble(
          dd.hl250,
          "tabubblecontainerA4",
          1,
          "% From 250-Day High vs 250-Day Low",
          subtitle,
          "",
          "% Below 250-Day High",
          "% Above 250-Day Low",
          null,
          1,
          "",
          false,
          false,
          true,
          true,
          false,
          0,
          0,
          highlight,
        );
        setTimeout(function () {
          treemap(data, "treecontainerB4", 1, 5, sectorDict, isMobile, highlight);
          bubble(
            dd.d5,
            "bubblecontainerB4",
            1,
            "Stock Performance vs Relative Volume",
            subtitle,
            "5 Days",
            "5 Days Return %",
            "5-day Volume Avg relative to 20-day Volume Avg",
            null,
            null,
            "x",
            true,
            true,
            null,
            null,
            true,
            1,
            0,
            highlight,
          );
          bubble(
            dd.ma50_long,
            "tabubblecontainerB4",
            1,
            "% From MA" + longperiod + " vs MA50",
            subtitle,
            "",
            "% From MA" + longperiod,
            "% From MA50",
            null,
            null,
            "",
            false,
            true,
            true,
            true,
            true,
            0,
            0,
            highlight,
          );
        }, 100);
        setTimeout(function () {
          treemap(data, "treecontainerC4", 1, 20, sectorDict, isMobile, highlight);
          bubble(
            dd.d20,
            "bubblecontainerC4",
            1,
            "Stock Performance vs Relative Volume",
            subtitle,
            "20 Days",
            "20 Days Return %",
            "20-day Volume Avg relative to 60-day Volume Avg",
            null,
            null,
            "x",
            true,
            true,
            null,
            null,
            true,
            1,
            0,
            highlight,
          );
          bubble(
            dd.rsi14w_d,
            "tabubblecontainerC4",
            1,
            "RSI Weekly vs RSI Daily",
            subtitle,
            "",
            "RSI Weekly",
            "RSI Daily",
            null,
            null,
            "",
            false,
            false,
            false,
            false,
            true,
            50,
            50,
            highlight,
          );
        }, 100);
        var dataTop10 = dd.d1.slice(0, 10);
        codeStrSQL = "";
        var codeArray = [];
        for (var i = 0; i < dataTop10.length; i++) {
          codeStrSQL += dataTop10[i].code;
          if (i < dataTop10.length - 1) codeStrSQL += ",";
          codeArray.push(dataTop10[i].code);
        }
        var dict = new Object();
        var daydict = {
          0: "00",
          1: "01",
          2: "02",
          3: "03",
          4: "04",
          5: "05",
          6: "06",
          7: "07",
          8: "08",
          9: "09",
          A: "10",
          B: "11",
          C: "12",
          D: "13",
          E: "14",
          F: "15",
          G: "16",
          H: "17",
          I: "18",
          J: "19",
          K: "20",
          L: "21",
          M: "22",
          N: "23",
          O: "24",
          P: "25",
          Q: "26",
          R: "27",
          S: "28",
          T: "29",
          U: "30",
          V: "31",
        };
        var isIEX = 0;
        if (tmpname == "NYSE" || tmpname == "NASDAQ") isIEX = 1;
        $.ajax({
          url: "db_top10_get.php?data=" + encodeURIComponent(codeStrSQL) + "&isIEX=" + isIEX,
          success: function (result) {
            var jsonObject = result.split(/\r?\n|\r/);
            for (var i = 0; i < jsonObject.length; i++) {
              if ((jsonObject[i].match(/,/g) || []).length == 1) jsonObject[i] = "," + jsonObject[i];
              var row = jsonObject[i].split(",");
              if (row.length == 3) {
                if (row[1].length == 1)
                  row[1] =
                    previousDate.substring(0, 7) +
                    row[1].substring(0, row[1].length - 1) +
                    daydict[row[1].substring(row[1].length - 1)];
                else if (row[1].length == 3)
                  row[1] =
                    previousDate.substring(0, 5) +
                    row[1].substring(0, row[1].length - 1) +
                    daydict[row[1].substring(row[1].length - 1)];
                else if (row[1].length == 5)
                  row[1] = "20" + row[1].substring(0, row[1].length - 1) + daydict[row[1].substring(row[1].length - 1)];
                row[1] = row[1].replace("-", "");
              }
              if (row.length == 3) {
                if (row[0] != "") previousName = row[0];
                else row[0] = previousName;
                row[2] /= 1;
                row[1] = row[1].substr(0, 4) + "-" + row[1].substr(4, 2) + "-" + row[1].substr(6, 2);
                var previousDate = row[1];
                if (dict[row[0]]) {
                  dict[row[0]].push([new Date(row[1]).getTime(), row[2]]);
                } else {
                  dict[row[0]] = [[new Date(row[1]).getTime(), row[2]]];
                }
              }
            }
            dict["tmp"] = [[1, 1]];
            codeArray.push("tmp");
            var browserwidth = document.documentElement.clientWidth || document.body.clientWidth || window.innerWidth;
            var rangeselector = 4;
            var creditYoffset = 26;
            if (browserwidth > 576) {
              rangeselector = 6;
              creditYoffset = 0;
            }
            stockCompare(
              "top10container4",
              dict,
              codeArray,
              indexconstituent + " Top 10 Market Cap Stocks Performance",
              "",
              "Performance %",
              "",
              "day",
              rangeselector,
              -560 + creditYoffset,
              1,
              true,
              true,
              dataTop10,
            );
          },
        });
      });
    }
  }
}
var dictYearlyTrend = new Object();
var dictYearlyTrend1920 = new Object();
var seriesname = [];
function seasonality(
  id,
  dict,
  indexname,
  monthlytable,
  slider,
  monthlytabletitle,
  chartcontainerSeasonality,
  firstClose,
  dailydata = null,
) {
  indexname = marketIndexDisplayName(indexname);
  if (dailydata !== null) {
    var dictYearlyTrend_local = new Object();
    if (dailydata.length > 0) {
      var lastdate = new Date(dailydata[dailydata.length - 1][0]);
      var count = 0;
      for (var i = 0; i < dailydata.length; i++) {
        var tmpdate = new Date(dailydata[i][0]);
        if (lastdate.getFullYear() - 5 > tmpdate.getFullYear()) continue;
        else {
          if (dictYearlyTrend_local[tmpdate.getFullYear()]) {
            dictYearlyTrend_local[tmpdate.getFullYear()].push([dayofyear(tmpdate), dailydata[i][1]]);
          } else {
            if (i > 0) {
              dictYearlyTrend_local[tmpdate.getFullYear()] = [[0, dailydata[i - 1][1]]];
            }
            if (dictYearlyTrend_local[tmpdate.getFullYear()]) {
              dictYearlyTrend_local[tmpdate.getFullYear()].push([dayofyear(tmpdate), dailydata[i][4]]);
            } else {
              dictYearlyTrend_local[tmpdate.getFullYear()] = [[dayofyear(tmpdate), dailydata[i][4]]];
            }
            dictYearlyTrend_local[tmpdate.getFullYear()].push([dayofyear(tmpdate), dailydata[i][1]]);
            seriesname[count] = tmpdate.getFullYear();
            count++;
          }
        }
      }
    }
    var browserwidth = document.documentElement.clientWidth || document.body.clientWidth || window.innerWidth;
    yearlyTrendChart(
      id,
      dictYearlyTrend_local,
      seriesname,
      indexname + (id.endsWith("1920") ? "" : " Index"),
      browserwidth,
      true,
      indexname,
      "",
      true,
    );
    if (id.endsWith("1920")) dictYearlyTrend1920 = dictYearlyTrend_local;
    else dictYearlyTrend = dictYearlyTrend_local;
  }
  var subtitle =
    chartcontainerSeasonality == "chartcontainerSeasonality1700"
      ? "Merging with pre-February 1885 UK data"
      : chartcontainerSeasonality == "chartcontainerSeasonality1841"
        ? "Merging with pre-July 1964 HK & UK data"
        : indexname;
  monthlytabledata = seasonalityChart(
    indexname + (indexname == "Gold Price" ? "" : " Index"),
    dict[indexname + " Monthly"],
    firstClose,
    chartcontainerSeasonality,
    subtitle,
  );
  if (monthlytabledata !== null) {
    var monthlyTableIndexName =
      monthlytabletitle == "monthlytabletitle"
        ? window.__MARKET_PAGE_CONFIG.indexname
        : marketIndexDisplayName(indexname);
    document.getElementById(monthlytabletitle).textContent =
      monthlyTableIndexName + (monthlyTableIndexName == "Gold Price" ? " Monthly Return %" : " Index Monthly Return %");
    var dataSet = [];
    Object.keys(monthlytabledata).forEach(function (key) {
      var dataSettmp = [];
      dataSettmp = [key, null, null, null, null, null, null, null, null, null, null, null, null, null];
      for (const [key1, value1] of Object.entries(monthlytabledata[key])) {
        for (const [key2, value2] of Object.entries(value1)) {
          if (key2 == "January") dataSettmp[1] = value2;
          else if (key2 == "February") dataSettmp[2] = value2;
          else if (key2 == "March") dataSettmp[3] = value2;
          else if (key2 == "April") dataSettmp[4] = value2;
          else if (key2 == "May") dataSettmp[5] = value2;
          else if (key2 == "June") dataSettmp[6] = value2;
          else if (key2 == "July") dataSettmp[7] = value2;
          else if (key2 == "August") dataSettmp[8] = value2;
          else if (key2 == "September") dataSettmp[9] = value2;
          else if (key2 == "October") dataSettmp[10] = value2;
          else if (key2 == "November") dataSettmp[11] = value2;
          else if (key2 == "December") dataSettmp[12] = value2;
          else if (key2 == "YTD") dataSettmp[13] = value2;
        }
      }
      dataSet.push(dataSettmp);
    });
    var table = $(monthlytable).DataTable({
      responsive: true,
      order: [[0, "desc"]],
      columns: [
        { title: "Year", className: "dt-body-center" },
        { title: "Jan", className: "dt-body-center" },
        { title: "Feb", className: "dt-body-center" },
        { title: "Mar", className: "dt-body-center" },
        { title: "Apr", className: "dt-body-center" },
        { title: "May", className: "dt-body-center" },
        { title: "Jun", className: "dt-body-center" },
        { title: "Jul", className: "dt-body-center" },
        { title: "Aug", className: "dt-body-center" },
        { title: "Sep", className: "dt-body-center" },
        { title: "Oct", className: "dt-body-center" },
        { title: "Nov", className: "dt-body-center" },
        { title: "Dec", className: "dt-body-center" },
        { title: "YTD", className: "dt-body-center" },
      ],
      data: dataSet,
      searching: false,
      paging: false,
      info: false,
      rowCallback: function (row, data, index) {
        $(row).find("td:eq(0)").css("color", "dimgrey").css("font-weight", "bold").css("font-size", "14px");
        for (var i = 1; i < data.length; i++) {
          if (data[i] === null) continue;
          if (data[i] >= -0.5 && data[i] < 0.5) {
            $(row)
              .find("td:eq(" + i + ")")
              .css("background-color", "#666666")
              .css("color", "white")
              .css("font-weight", "bold")
              .css("font-size", "14px");
          } else if (data[i] >= 0.5 && data[i] < 1.5) {
            $(row)
              .find("td:eq(" + i + ")")
              .css("background-color", "#008f00")
              .css("color", "white")
              .css("font-weight", "bold")
              .css("font-size", "14px");
          } else if (data[i] >= 1.5 && data[i] < 4.5) {
            $(row)
              .find("td:eq(" + i + ")")
              .css("background-color", "#009900")
              .css("color", "white")
              .css("font-weight", "bold")
              .css("font-size", "14px");
          } else if (data[i] >= 4.5 && data[i] < 7.5) {
            $(row)
              .find("td:eq(" + i + ")")
              .css("background-color", "#00ba00")
              .css("color", "white")
              .css("font-weight", "bold")
              .css("font-size", "14px");
          } else if (data[i] >= 7.5 && data[i] < 10.5) {
            $(row)
              .find("td:eq(" + i + ")")
              .css("background-color", "#00dd00")
              .css("color", "white")
              .css("font-weight", "bold")
              .css("font-size", "14px");
          } else if (data[i] >= 10.5) {
            $(row)
              .find("td:eq(" + i + ")")
              .css("background-color", "#00ff00")
              .css("color", "white")
              .css("font-weight", "bold")
              .css("font-size", "14px");
          } else if (data[i] >= -1.5 && data[i] < -0.5) {
            $(row)
              .find("td:eq(" + i + ")")
              .css("background-color", "#8f0000")
              .css("color", "white")
              .css("font-weight", "bold")
              .css("font-size", "14px");
          } else if (data[i] >= -4.5 && data[i] < -1.5) {
            $(row)
              .find("td:eq(" + i + ")")
              .css("background-color", "#990000")
              .css("color", "white")
              .css("font-weight", "bold")
              .css("font-size", "14px");
          } else if (data[i] >= -7.5 && data[i] < -4.5) {
            $(row)
              .find("td:eq(" + i + ")")
              .css("background-color", "#ba0000")
              .css("color", "white")
              .css("font-weight", "bold")
              .css("font-size", "14px");
          } else if (data[i] >= -10.5 && data[i] < -7.5) {
            $(row)
              .find("td:eq(" + i + ")")
              .css("background-color", "#dd0000")
              .css("color", "white")
              .css("font-weight", "bold")
              .css("font-size", "14px");
          } else if (data[i] < -10.5) {
            $(row)
              .find("td:eq(" + i + ")")
              .css("background-color", "#ff0000")
              .css("color", "white")
              .css("font-weight", "bold")
              .css("font-size", "14px");
          }
          if (i == data.length - 1) {
            $(row)
              .find("td:eq(" + i + ")")
              .css("text-shadow", "0 0 3px #000000, 0 0 5px #000000")
              .css("border-left", "2px solid #000");
          }
        }
      },
      createdRow: function (row, data, dataIndex) {
        if (chartcontainerSeasonality == "chartcontainerSeasonality1700" && data[0] == "1914") {
          var startCol = 8;
          $("td", row)
            .eq(startCol)
            .attr("colspan", 4)
            .addClass("text-center")
            .text("World War I Stock Market Shutdown")
            .css("font-weight", "bold");
          for (var i = 0; i < 3; i++) {
            $("td", row)
              .eq(startCol + 1)
              .remove();
          }
          var decCell = $("td", row).eq(startCol + 1);
          var lastCell = $("td", row).eq(startCol + 2);
          decCell
            .css("background-color", "red")
            .css("color", "white")
            .css("font-weight", "bold")
            .css("font-size", "14px");
          lastCell
            .css("background-color", "red")
            .css("color", "white")
            .css("font-weight", "bold")
            .css("font-size", "14px")
            .css("text-shadow", "0 0 3px #000000, 0 0 5px #000000")
            .css("border-left", "2px solid #000");
        }
      },
    });
  }
  var min_current = 0;
  var max_current = 0;
  if (
    dict[indexname + " Monthly"].length > 0 &&
    dict[indexname + " Monthly"].length - 1 > 0 &&
    dict[indexname + " Monthly"][0].length > 0 &&
    dict[indexname + " Monthly"][dict[indexname + " Monthly"].length - 1].length > 0
  ) {
    min_current = new Date(dict[indexname + " Monthly"][0][0]).getFullYear();
    max_current = new Date(dict[indexname + " Monthly"][dict[indexname + " Monthly"].length - 1][0]).getFullYear();
  }
  $(slider).ionRangeSlider({
    skin: "round",
    prettify_enabled: false,
    grid_num: 5,
    drag_interval: true,
    min: min_current,
    max: max_current,
    from: min_current,
    to: max_current,
    onChange: function (data) {
      var dictIndexnameMonthly = dict[indexname + " Monthly"].map((x) => x);
      var minRangeValue = data.from;
      var maxRangeValue = data.to;
      if (min_current == minRangeValue && max_current == maxRangeValue) return;
      if (minRangeValue !== null && maxRangeValue !== null) {
        var startIndex = 0;
        var endIndex = dictIndexnameMonthly.length - 1;
        for (var i = 0; i < dictIndexnameMonthly.length; i++) {
          if (
            i > 0 &&
            new Date(dictIndexnameMonthly[i][0]).getFullYear() == minRangeValue &&
            new Date(dictIndexnameMonthly[i - 1][0]).getFullYear() < minRangeValue
          )
            startIndex = i - 1;
          if (new Date(dictIndexnameMonthly[i][0]).getFullYear() < maxRangeValue + 1) {
            endIndex = i;
          }
        }
      }
      if (endIndex >= 0) {
        dictIndexnameMonthly.splice(endIndex + 1);
      }
      if (startIndex >= 0) {
        dictIndexnameMonthly.splice(0, startIndex);
      }
      seasonalityChart(
        indexname + " Index",
        dictIndexnameMonthly,
        dictIndexnameMonthly[0][0] == dict[indexname + " Monthly"][0][0] &&
          new Date(dictIndexnameMonthly[0][0]).getFullYear() == minRangeValue
          ? firstClose
          : null,
        chartcontainerSeasonality,
        subtitle,
      );
      min_current = minRangeValue;
      max_current = maxRangeValue;
    },
  });
}
function datedecrypt(date) {
  if (date.length == 3) {
    return "200" + date.substring(0, 1) + "-" + monthdict[date.substring(1, 2)] + "-" + daydict[date.substring(2, 3)];
  } else if (date.length == 4) {
    return "20" + date.substring(0, 2) + "-" + monthdict[date.substring(2, 3)] + "-" + daydict[date.substring(3, 4)];
  } else return "";
}
function dayofyear(date) {
  var start = new Date(date.getFullYear(), 0, 0);
  var diff = date - start;
  var oneDay = 1e3 * 60 * 60 * 24;
  return (day = Math.floor(diff / oneDay));
}
jQuery(window).load(function () {
  if (marketPreview) return;
  if (toMap == "1" || toMap == "5" || toMap == "20") {
    if (sort == "") jQuery("html,body").animate({ scrollTop: $("#Heatmap").offset().top - 85 }, 1e3);
    else jQuery("html,body").animate({ scrollTop: 0 }, 1e3);
    if (toMap == "5") $('a[href="#maptab-2"]').click();
    else if (toMap == "20") $('a[href="#maptab-3"]').click();
  } else jQuery("html,body").animate({ scrollTop: 0 }, 1e3);
});
$(document).ready(function () {
  $("a.mynav-link").click(function () {
    if (
      !(this.hash == "#tab-1" && tab1loaded) &&
      !(this.hash == "#tab-2" && tab2loaded) &&
      !(this.hash == "#tab-3" && tab3loaded) &&
      !(this.hash == "#tab-4" && tab4loaded) &&
      !(this.hash == "#tab-5" && tab5loaded) &&
      !(this.hash == "#tab-6" && tab6loaded) &&
      !(this.hash == "#tab-7" && tab7loaded) &&
      !(this.hash == "#tab-8" && tab8loaded) &&
      !(this.hash == "#tab-9" && tab9loaded) &&
      !(this.hash == "#tab-10" && tab10loaded) &&
      !(this.hash == "#tab-11" && tab11loaded) &&
      !(this.hash == "#tab-12" && tab12loaded) &&
      !(this.hash == "#tab-13" && tab13loaded) &&
      !(this.hash == "#tab-14" && tab14loaded)
    ) {
      window.location.href = this.hash;
      jQuery("html,body").animate({ scrollTop: 0 }, 1e3);
    }
    highchartReflow();
  });
  $("a.nl").click(function () {
    highchartReflow();
  });
});
function highchartReflow() {
  setTimeout(function () {
    if (Highcharts.charts) {
      for (var i = Highcharts.charts.length - 1; i >= 0; i--) {
        var chart = Highcharts.charts[i];
        if (chart && chart !== undefined && chart.renderTo !== null) {
          chart.reflow();
        }
      }
    }
  }, 0);
}
function returnComment(indexname, priceData, returnData, timeframe) {
  indexname = marketIndexDisplayName(indexname);
  var comment = "";
  var upCount = 0;
  var downCount = 0;
  var sinceCount = 0;
  var sinceDate0 = new Date(priceData[0][0]);
  var totalLoss;
  var totalGain;
  if (priceData.length > 1) {
    var stopCount = false;
    for (var i = priceData.length - 1; i >= 0; i--) {
      if (i == priceData.length - 1) {
        if (priceData[i][1] > priceData[i - 1][1]) {
          upCount++;
          totalGain = priceData[i][1] / priceData[i - 1][1];
        } else if (priceData[i][1] < priceData[i - 1][1]) {
          downCount++;
          totalLoss = priceData[i][1] / priceData[i - 1][1];
        } else break;
      } else {
        if (!stopCount && upCount > 0 && priceData[i][1] > priceData[i - 1][1]) {
          upCount++;
          totalGain *= priceData[i][1] / priceData[i - 1][1];
        } else if (!stopCount && downCount > 0 && priceData[i][1] < priceData[i - 1][1]) {
          downCount++;
          totalLoss *= priceData[i][1] / priceData[i - 1][1];
        } else {
          stopCount = true;
          if (i > 0 && upCount > 0 && priceData[i][1] > priceData[i - 1][1]) {
            sinceCount++;
          } else if (i > 0 && downCount > 0 && priceData[i][1] < priceData[i - 1][1]) {
            sinceCount++;
          } else if (upCount > 0 && sinceCount >= upCount) {
            sinceDate0 = new Date(priceData[i + sinceCount][0]);
            break;
          } else if (downCount > 0 && sinceCount >= downCount) {
            sinceDate0 = new Date(priceData[i + sinceCount][0]);
            break;
          } else {
            sinceCount = 0;
          }
        }
      }
    }
  }
  var TAcommentTXT = ['<table style="width:100%; line-height: 1.5">'];
  var TAcommentHTMLup =
    '<tr><td style="width:10px;"><font size="5"><i class="fas fa-smile-beam" style="color:#80bf0c"></i></font> </td><td>{0}</td></tr>';
  var TAcommentHTMLdown =
    '<tr><td style="width:10px;"><font size="5"><i class="fas fa-frown-open" style="color:#ff7070"></i></font> </td><td>{0}</td></tr>';
  var TAcommentHTMLup1st =
    '<tr><td rowspan="5" style="text-align:left; vertical-align: top; padding:10px 20px 0 10px; white-space:nowrap; width:55px; font-size:13px"><b>Analysis:</b></td><td style="width:10px;"><font size="5"><i class="fas fa-smile-beam" style="color:#80bf0c"></i></font> </td><td style="font-size:13px">{0}</td></tr>';
  var TAcommentHTMLdown1st =
    '<tr><td rowspan="5" style="text-align:left; vertical-align: top; padding:10px 20px 0 10px; white-space:nowrap; width:55px; font-size:13px"><b>Analysis:</b></td><td style="width:10px;"><font size="5"><i class="fas fa-frown-open" style="color:#ff7070"></i></font> </td><td style="font-size:13px">{0}</td></tr>';
  if (upCount > 1) {
    comment +=
      indexname +
      " rose " +
      upCount +
      " " +
      timeframe +
      ' in a row with a total gain of <span style="font-weight:bold">+' +
      rounding((totalGain - 1) * 100, 100) +
      "%</span>. The longest winning streak since " +
      sinceDate0.toISOString().slice(0, 10) +
      " " +
      sinceDate0.toLocaleDateString("en-US", { weekday: "short" });
    TAcommentTXT.push(TAcommentHTMLup1st.format(comment));
  } else if (downCount > 1) {
    comment +=
      indexname +
      " fell " +
      downCount +
      " " +
      timeframe +
      ' in a row with a total loss of <span style="color:red;font-weight:bold">' +
      rounding((totalLoss - 1) * 100, 100) +
      "%</span>. The longest losing streak since " +
      sinceDate0.toISOString().slice(0, 10) +
      " " +
      sinceDate0.toLocaleDateString("en-US", { weekday: "short" });
    TAcommentTXT.push(TAcommentHTMLdown1st.format(comment));
  }
  if (returnData[returnData.length - 1][1] < 0) {
    var minSince = 0;
    for (j = returnData.length - 2; j >= 0; j--) {
      var advtmp = returnData[j][1];
      if (returnData[returnData.length - 1][1] > advtmp) {
        minSince = returnData.length - 1 - j;
        break;
      }
    }
    if (minSince > 5) {
      var sinceDate = new Date(returnData[returnData.length - 1 - minSince][0]);
      var sinceDateStr =
        sinceDate.toISOString().slice(0, 10) + " " + sinceDate.toLocaleDateString("en-US", { weekday: "short" });
      var sincetxt =
        '<span style="color:red;font-weight:bold">' +
        returnData[returnData.length - 1][1] +
        "%</span> is the worst " +
        (timeframe == "days"
          ? timeframe.substring(0, timeframe.length - 2) + "i"
          : timeframe.substring(0, timeframe.length - 1)) +
        "ly loss in " +
        minSince +
        " " +
        timeframe +
        " since " +
        sinceDateStr;
      if (upCount > 1 || downCount > 1)
        TAcommentTXT.push(TAcommentHTMLdown.format(sincetxt.replace("dayly", "daily").replace("$-", "-$")));
      else TAcommentTXT.push(TAcommentHTMLdown1st.format(sincetxt.replace("dayly", "daily").replace("$-", "-$")));
    }
  } else if (returnData[returnData.length - 1][1] > 0) {
    var maxSince = 0;
    for (j = returnData.length - 2; j >= 0; j--) {
      var advtmp = returnData[j][1];
      if (returnData[returnData.length - 1][1] < advtmp) {
        maxSince = returnData.length - 1 - j;
        break;
      }
    }
    if (maxSince > 5) {
      var sinceDate = new Date(returnData[returnData.length - 1 - maxSince][0]);
      var sinceDateStr =
        sinceDate.toISOString().slice(0, 10) + " " + sinceDate.toLocaleDateString("en-US", { weekday: "short" });
      var sincetxt =
        '<span style="font-weight:bold">+' +
        returnData[returnData.length - 1][1] +
        "%</span> is the best " +
        (timeframe == "days"
          ? timeframe.substring(0, timeframe.length - 2) + "i"
          : timeframe.substring(0, timeframe.length - 1)) +
        "ly gain in " +
        maxSince +
        " " +
        timeframe +
        " since " +
        sinceDateStr;
      if (upCount > 1 || downCount > 1) TAcommentTXT.push(TAcommentHTMLup.format(sincetxt.replace("dayly", "daily")));
      else TAcommentTXT.push(TAcommentHTMLup1st.format(sincetxt.replace("dayly", "daily")));
    }
  }
  return TAcommentTXT.join("") + "</table><br>";
}
function CCASSComment(returnData, timeframe) {
  var comment = "";
  var upCount = 0;
  var downCount = 0;
  var sinceCount = 0;
  var totalLoss;
  var totalGain;
  if (returnData.length > 1) {
    var stopCount = false;
    for (var i = returnData.length - 1; i >= 0; i--) {
      if (i == returnData.length - 1) {
        if (returnData[i][1] > 0) {
          upCount++;
          totalGain = returnData[i][1];
        } else if (returnData[i][1] < 0) {
          downCount++;
          totalLoss = returnData[i][1];
        } else break;
      } else {
        if (!stopCount && upCount > 0 && returnData[i][1] > 0) {
          upCount++;
          totalGain += returnData[i][1];
        } else if (!stopCount && downCount > 0 && returnData[i][1] < 0) {
          downCount++;
          totalLoss += returnData[i][1];
        } else {
          stopCount = true;
          if (i > 0 && upCount > 0 && returnData[i][1] > 0) {
            sinceCount++;
          } else if (i > 0 && downCount > 0 && returnData[i][1] < 0) {
            sinceCount++;
          } else if (upCount > 0 && sinceCount >= upCount) {
            sinceDate0 = new Date(returnData[i + sinceCount][0]);
            break;
          } else if (downCount > 0 && sinceCount >= downCount) {
            sinceDate0 = new Date(returnData[i + sinceCount][0]);
            break;
          } else {
            sinceCount = 0;
          }
        }
      }
    }
  }
  var TAcommentTXT = ['<table style="width:100%; line-height: 1.5">'];
  var TAcommentHTMLup =
    '<tr><td style="width:10px;"><font size="5"><i class="fas fa-smile-beam" style="color:#80bf0c"></i></font> </td><td>{0}</td></tr>';
  var TAcommentHTMLdown =
    '<tr><td style="width:10px;"><font size="5"><i class="fas fa-frown-open" style="color:#ff7070"></i></font> </td><td>{0}</td></tr>';
  var TAcommentHTMLup1st =
    '<tr><td rowspan="5" style="text-align:left; vertical-align: top; padding:10px 20px 0 10px; white-space:nowrap; width:55px; font-size:13px"><b>Analysis:</b></td><td style="width:10px;"><font size="5"><i class="fas fa-smile-beam" style="color:#80bf0c"></i></font> </td><td style="font-size:13px">{0}</td></tr>';
  var TAcommentHTMLdown1st =
    '<tr><td rowspan="5" style="text-align:left; vertical-align: top; padding:10px 20px 0 10px; white-space:nowrap; width:55px; font-size:13px"><b>Analysis:</b></td><td style="width:10px;"><font size="5"><i class="fas fa-frown-open" style="color:#ff7070"></i></font> </td><td style="font-size:13px">{0}</td></tr>';
  var TAcommentHTMLsideway =
    '<tr><td style="width:10px;"><font size="5"><i class="fas fa-meh" style="color:darkgrey"></i></font> </td><td>{0}</td></tr>';
  var TAcommentHTMLsideway1st =
    '<tr><td rowspan="5" style="text-align:left; vertical-align: top; padding:10px 20px 0 10px; white-space:nowrap; width:55px"><b>Analysis:</b></td><td style="width:10px;"><font size="5"><i class="fas fa-meh" style="color:darkgrey"></i></font> </td><td>{0}</td></tr>';
  if (upCount > 1) {
    comment +=
      "Southbound funds have recorded inflows for " +
      upCount +
      " consecutive " +
      timeframe +
      's with a net fund inflow of <span style="font-weight:bold">$' +
      rounding(totalGain / 1e3, 1e3) +
      " bil</span>, the longest " +
      timeframe +
      'ly inflow streak since <span style="white-space:nowrap;">' +
      sinceDate0.toISOString().slice(0, 10) +
      "</span> " +
      sinceDate0.toLocaleDateString("en-US", { weekday: "short" });
    TAcommentTXT.push(TAcommentHTMLup1st.format(comment.replace("dayly", "daily")));
  } else if (downCount > 1) {
    comment +=
      "Southbound funds have recorded outflow for " +
      downCount +
      " consecutive " +
      timeframe +
      's with a net fund outflow of <span style="color:red;font-weight:bold">$' +
      rounding(totalLoss / 1e3, 1e3) +
      " bil</span>, the longest " +
      timeframe +
      'ly outflow streak since <span style="white-space:nowrap;">' +
      sinceDate0.toISOString().slice(0, 10) +
      "</span> " +
      sinceDate0.toLocaleDateString("en-US", { weekday: "short" });
    TAcommentTXT.push(TAcommentHTMLdown1st.format(comment.replace("dayly", "daily")));
  }
  if (timeframe == "month") {
    if (returnData[returnData.length - 1][1] > 0)
      TAcommentTXT.push(
        TAcommentHTMLup.format(
          formatToMonthYear(returnData[returnData.length - 1][0]) +
            ' has a net fund inflow of <span style="font-weight:bold">$' +
            rounding(returnData[returnData.length - 1][1] / 1e3, 1e3) +
            " bil</span>",
        ),
      );
    else if (returnData[returnData.length - 1][1] < 0)
      TAcommentTXT.push(
        TAcommentHTMLdown.format(
          formatToMonthYear(returnData[returnData.length - 1][0]) +
            ' has a net find outflow of <span style="color:red;font-weight:bold">$' +
            rounding(returnData[returnData.length - 1][1] / 1e3, 1e3) +
            " bil</span>",
        ),
      );
    else
      TAcommentTXT.push(
        TAcommentHTMLsideway.format(
          formatToMonthYear(returnData[returnData.length - 1][0]) + " has a net fund flow of $0",
        ),
      );
  }
  if (returnData[returnData.length - 1][1] < 0) {
    var minSince = 0;
    for (j = returnData.length - 2; j >= 0; j--) {
      var advtmp = returnData[j][1];
      if (returnData[returnData.length - 1][1] > advtmp) {
        minSince = returnData.length - 1 - j;
        break;
      }
    }
    if (minSince > 5) {
      var sinceDate = new Date(returnData[returnData.length - 1 - minSince][0]);
      var sinceDateStr =
        sinceDate.toISOString().slice(0, 10) + " " + sinceDate.toLocaleDateString("en-US", { weekday: "short" });
      var sincetxt =
        '<span style="color:red;font-weight:bold">$' +
        rounding(returnData[returnData.length - 1][1] / 1e3, 1e3) +
        " bil</span> is the worst net " +
        (timeframe == "days"
          ? timeframe.substring(0, timeframe.length - 2) + "i"
          : timeframe.substring(0, timeframe.length)) +
        "ly outflow in " +
        minSince +
        " " +
        timeframe +
        " since " +
        sinceDateStr;
      if (upCount > 1 || downCount > 1)
        TAcommentTXT.push(TAcommentHTMLdown.format(sincetxt.replace("dayly", "daily").replace("$-", "-$")));
      else TAcommentTXT.push(TAcommentHTMLdown1st.format(sincetxt.replace("dayly", "daily").replace("$-", "-$")));
    }
  } else if (returnData[returnData.length - 1][1] > 0) {
    var maxSince = 0;
    for (j = returnData.length - 2; j >= 0; j--) {
      var advtmp = returnData[j][1];
      if (returnData[returnData.length - 1][1] < advtmp) {
        maxSince = returnData.length - 1 - j;
        break;
      }
    }
    if (maxSince > 5) {
      var sinceDate = new Date(returnData[returnData.length - 1 - maxSince][0]);
      var sinceDateStr =
        sinceDate.toISOString().slice(0, 10) + " " + sinceDate.toLocaleDateString("en-US", { weekday: "short" });
      var sincetxt =
        '<span style="font-weight:bold">+$' +
        rounding(returnData[returnData.length - 1][1] / 1e3, 1e3) +
        " bil</span> is the best net " +
        (timeframe == "days"
          ? timeframe.substring(0, timeframe.length - 2) + "i"
          : timeframe.substring(0, timeframe.length)) +
        "ly inflow in " +
        maxSince +
        " " +
        timeframe +
        " since " +
        sinceDateStr;
      if (upCount > 1 || downCount > 1) TAcommentTXT.push(TAcommentHTMLup.format(sincetxt.replace("dayly", "daily")));
      else TAcommentTXT.push(TAcommentHTMLup1st.format(sincetxt.replace("dayly", "daily")));
    }
  }
  return TAcommentTXT.join("") + "</table><br>";
}
function CCASSyearlyComment(currentYear, currentYearFund, previousYear, previousYearFund) {
  var comment = "";
  var upCount = 0;
  var downCount = 0;
  var sinceCount = 0;
  var totalLoss;
  var totalGain;
  var TAcommentTXT = ['<table style="width:100%; line-height: 1.5">'];
  var TAcommentHTMLup =
    '<tr><td style="width:10px;"><font size="5"><i class="fas fa-smile-beam" style="color:#80bf0c"></i></font> </td><td>{0}</td></tr>';
  var TAcommentHTMLdown =
    '<tr><td style="width:10px;"><font size="5"><i class="fas fa-frown-open" style="color:#ff7070"></i></font> </td><td>{0}</td></tr>';
  var TAcommentHTMLup1st =
    '<tr><td rowspan="5" style="text-align:left; vertical-align: top; padding:10px 20px 0 10px; white-space:nowrap; width:55px; font-size:13px"><b>Analysis:</b></td><td style="width:10px;"><font size="5"><i class="fas fa-smile-beam" style="color:#80bf0c"></i></font> </td><td style="font-size:13px">{0}</td></tr>';
  var TAcommentHTMLdown1st =
    '<tr><td rowspan="5" style="text-align:left; vertical-align: top; padding:10px 20px 0 10px; white-space:nowrap; width:55px; font-size:13px"><b>Analysis:</b></td><td style="width:10px;"><font size="5"><i class="fas fa-frown-open" style="color:#ff7070"></i></font> </td><td style="font-size:13px">{0}</td></tr>';
  var TAcommentHTMLsideway =
    '<tr><td style="width:10px;"><font size="5"><i class="fas fa-meh" style="color:darkgrey"></i></font> </td><td>{0}</td></tr>';
  var TAcommentHTMLsideway1st =
    '<tr><td rowspan="5" style="text-align:left; vertical-align: top; padding:10px 20px 0 10px; white-space:nowrap; width:55px"><b>Analysis:</b></td><td style="width:10px;"><font size="5"><i class="fas fa-meh" style="color:darkgrey"></i></font> </td><td>{0}</td></tr>';
  var percentage = previousYearFund != 0 ? rounding((currentYearFund / previousYearFund - 1) * 100, 1) : null;
  var str =
    percentage !== null
      ? 'which is <span style="font-weight:bold">' +
        percentage +
        (percentage > 0 ? "%</span> higher than" : "%</span> lower than")
      : "";
  if (currentYearFund > 0) {
    comment +=
      currentYear +
      ' has a net fund inflow of <span style="font-weight:bold">$' +
      rounding(currentYearFund / 1e3, 1e3) +
      " bil</span>, " +
      str +
      ' the net fund inflow of <span style="font-weight:bold">$' +
      rounding(previousYearFund / 1e3, 1e3) +
      " bil</span> during the same period in " +
      previousYear;
    TAcommentTXT.push(TAcommentHTMLup1st.format(comment));
  } else if (currentYearFund < 0) {
    comment +=
      currentYear +
      ' has a net fund inflow of <span style="color:red;font-weight:bold">$' +
      rounding(currentYearFund / 1e3, 1e3) +
      " bil</span>, " +
      str +
      ' the net fund inflow of <span style="font-weight:bold">$' +
      rounding(previousYearFund / 1e3, 1e3) +
      " bil</span> during the same period in " +
      previousYear;
    TAcommentTXT.push(TAcommentHTMLdown1st.format(comment));
  } else {
    comment +=
      currentYear +
      ' has a net fund inflow of <span style="font-weight:bold">$' +
      rounding(currentYearFund / 1e3, 1e3) +
      " bil</span>, " +
      str +
      ' the net fund inflow of <span style="font-weight:bold">$' +
      rounding(previousYearFund / 1e3, 1e3) +
      " bil</span> during the same period in " +
      previousYear;
    TAcommentTXT.push(TAcommentHTMLsideway1st.format(comment));
  }
  return TAcommentTXT.join("") + "</table><br>";
}
function openTOOL() {
  var codeStr = encodeURIComponent(codeStrSQL);
  codeStr = codeStr.trim();
  if (codeStr.startsWith(",")) codeStr = codeStr.substring(1);
  if (codeStr.endsWith(",")) codeStr = codeStr.substring(0, codeStr.length - 1);
  location.href = "tool?code=" + codeStr.trim();
}
const items = document.querySelectorAll(".masonry-item");
items.forEach((item) => {
  item.addEventListener("mousemove", (e) => {
    const rect = item.getBoundingClientRect();
    const itemWidth = rect.width;
    const itemHeight = rect.height;
    const mouseX = e.clientX - rect.left;
    const mouseY = e.clientY - rect.top;
    const maxAngle = 15;
    const rotateY = (mouseX / itemWidth - 0.5) * 2 * maxAngle;
    const rotateX = -(mouseY / itemHeight - 0.5) * 2 * maxAngle;
    item.style.transform = `perspective(800px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale(1.05)`;
  });
  item.addEventListener("mouseleave", () => {
    item.style.transform = "perspective(800px) rotateX(0deg) rotateY(0deg) scale(1)";
  });
});
function YearlyTrendToggle(isPercent, id, Series_Name = "") {
  if (Series_Name == "") Series_Name = indexname;
  var browserwidth = document.documentElement.clientWidth || document.body.clientWidth || window.innerWidth;
  yearlyTrendChart(
    id,
    id.endsWith("1920") ? dictYearlyTrend1920 : dictYearlyTrend,
    seriesname,
    Series_Name + (id.endsWith("1920") ? "" : " Index"),
    browserwidth,
    isPercent || id.endsWith("1920"),
    indexname,
    "",
    isPercent,
  );
}
$(".showNote").click(function () {
  const $btn = $(this);
  const $note = $btn.next(".noteWrapper");
  const isCollapsed = $note.hasClass("collapsed");
  $note.toggleClass("collapsed", !isCollapsed).toggleClass("expanded", isCollapsed);
  $btn.text(isCollapsed ? "Show less" : "Show more");
});
function CCASSmonthlyCompression(rawData) {
  const monthlyData = {};
  rawData.forEach(([timestamp, value]) => {
    const date = new Date(timestamp);
    const monthKey = `${date.getFullYear()}-${(date.getMonth() + 1).toString().padStart(2, "0")}`;
    if (!monthlyData[monthKey]) {
      monthlyData[monthKey] = 0;
    }
    monthlyData[monthKey] += value;
  });
  const result = Object.entries(monthlyData).map(([month, sum]) => {
    const [year, monthNum] = month.split("-");
    const monthTimestamp = new Date(`${year}-${monthNum}-01T00:00:00Z`).getTime();
    return [monthTimestamp, sum];
  });
  return result.sort((a, b) => a[0] - b[0]);
}
function formatToMonthYear(unixTimeMs) {
  const date = new Date(unixTimeMs);
  return date.toLocaleString("en-US", { month: "short", year: "numeric", timeZone: "UTC" });
}
function getTopBottom10Movers(dataArray) {
  const sorted = [...dataArray].sort(function (a, b) {
    if (a.y === null && b.y === null) return 0;
    if (a.y === null) return 1;
    if (b.y === null) return -1;
    return a.y - b.y;
  });
  const negatives = sorted.filter((item) => item.y !== null && item.y < 0);
  const positives = sorted.filter((item) => item.y !== null && item.y > 0);
  const bottom10 = negatives.slice(0, 10);
  const top10 = positives.slice(-10).reverse();
  return { top10: top10, bottom10: bottom10 };
}
function getTopBottom10HighLow(dataArray) {
  const sortedY = [...dataArray].sort(function (a, b) {
    if (a.y === null && b.y === null) return 0;
    if (a.y === null) return 1;
    if (b.y === null) return -1;
    return a.y - b.y;
  });
  const sortedX = [...dataArray].sort(function (a, b) {
    if (a.x === null && b.x === null) return 0;
    if (a.x === null) return 1;
    if (b.x === null) return -1;
    return a.x - b.x;
  });
  const bottomLow10 = sortedX.filter((item) => item.x !== null).slice(0, 10);
  const topLow10 = sortedX
    .filter((item) => item.x !== null)
    .slice(-10)
    .reverse();
  const bottomHigh10 = sortedY.filter((item) => item.y !== null).slice(0, 10);
  const topHigh10 = sortedY
    .filter((item) => item.y !== null)
    .slice(-10)
    .reverse();
  return { topLow10: topLow10, bottomLow10: bottomLow10, topHigh10: topHigh10, bottomHigh10: bottomHigh10 };
}
function getTopBottom10MA(dataArray) {
  const sortedY = [...dataArray].sort(function (a, b) {
    if (a.y === null && b.y === null) return 0;
    if (a.y === null) return 1;
    if (b.y === null) return -1;
    return a.y - b.y;
  });
  const sortedX = [...dataArray].sort(function (a, b) {
    if (a.x === null && b.x === null) return 0;
    if (a.x === null) return 1;
    if (b.x === null) return -1;
    return a.x - b.x;
  });
  const bottomLow10 = sortedX.filter((item) => item.x !== null && item.y < 0).slice(0, 10);
  const topLow10 = sortedX
    .filter((item) => item.x !== null && item.y > 0)
    .slice(-10)
    .reverse();
  const bottomHigh10 = sortedY.filter((item) => item.y !== null && item.y < 0).slice(0, 10);
  const topHigh10 = sortedY
    .filter((item) => item.y !== null && item.y > 0)
    .slice(-10)
    .reverse();
  return { topLow10: topLow10, bottomLow10: bottomLow10, topHigh10: topHigh10, bottomHigh10: bottomHigh10 };
}
function renderMovers(containerId, movers, subtitle, exchange, daysStr) {
  if (!containerId || !movers) return;
  var timeframe = daysStr.replace(" Performance", "");
  const timeframeNoSpaces = timeframe.replace(/\s/g, "");
  var cs = [];
  var chartcount = 0;
  let html = `\n        <div style="text-align:center; margin:15px 0 10px 0;font-size:12px">\n            ${addWeekday(subtitle, daysStr)}\n        </div>\n        <div style="display:flex; flex-wrap:wrap; justify-content:center; gap:20px;">\n            <div style="flex:1 1 300px; min-width:300px; max-width:550px; margin:0px 20px 20px 20px;">\n                <h4 style="text-align:center;color:#444444">Top Gainers (${timeframe})</h4>\n    `;
  if (movers.top10 && movers.top10.length > 0) {
    html += "<table border='0' cellspacing='0' cellpadding='4'>";
    movers.top10.forEach((item) => {
      const yVal = item.y !== null ? parseFloat(item.y).toFixed(1) : "N/A";
      let nameHtml = item.name.startsWith(item.code)
        ? item.name.replace(
            new RegExp("^" + item.code),
            `<a href="stockinfo?code=${item.code}" target="_blank" style="font-weight:500">${item.code}</a>`,
          )
        : item.name;
      html += `<tr><td>${nameHtml}</td><td><a href="stockinfo?code=${item.code}" target="_blank"><span style="cursor:pointer" title="6-month chart" id="sparkline${exchange}${timeframeNoSpaces}${chartcount}"></span></a></td><td style="color:green;font-weight:550">+${yVal}%</td></tr>`;
      var closeSeries = item.s;
      closeSeries = closeSeries.endsWith("," + item.close) ? closeSeries : closeSeries + "," + item.close;
      cs.push(closeSeries.split(","));
      chartcount++;
    });
    html += "</table>";
  } else {
    html += "<p>No positive movers found.</p>";
  }
  html += `\n            </div>\n            <div style="flex:1 1 300px; min-width:300px; max-width:550px; margin:0px 20px 20px 20px;">\n                <h4 style="text-align:center;color:#444444">Top Losers (${timeframe})</h4>\n    `;
  if (movers.bottom10 && movers.bottom10.length > 0) {
    html += "<table border='0' cellspacing='0' cellpadding='4'>";
    movers.bottom10.forEach((item) => {
      const yVal = item.y !== null ? parseFloat(item.y).toFixed(1) : "N/A";
      let nameHtml = item.name.startsWith(item.code)
        ? item.name.replace(
            new RegExp("^" + item.code),
            `<a href="stockinfo?code=${item.code}" target="_blank" style="font-weight:500">${item.code}</a>`,
          )
        : item.name;
      html += `<tr><td>${nameHtml}</td><td><a href="stockinfo?code=${item.code}" target="_blank"><span style="cursor:pointer" title="6-month chart" id="sparkline${exchange}${timeframeNoSpaces}${chartcount}"></span></a></td><td style="color:red;font-weight:550">${yVal}%</td></tr>`;
      var closeSeries = item.s;
      closeSeries = closeSeries.endsWith("," + item.close) ? closeSeries : closeSeries + "," + item.close;
      cs.push(closeSeries.split(","));
      chartcount++;
    });
    html += "</table>";
  } else {
    html += "<p>No negative movers found.</p>";
  }
  html += `\n            </div>\n        </div>\n    `;
  const container = document.getElementById(containerId);
  if (container) container.innerHTML = html;
  for (var i = 0; i < cs.length; i++) {
    if (cs[i] !== null && cs[i] != undefined && cs[i].length > 0) {
      var cs_number = cs[i].map(Number);
      if (cs_number !== null && cs_number != undefined && cs_number.length > 0) {
        var aaa = `#sparkline${timeframeNoSpaces}${i}`;
        $(`#sparkline${exchange}${timeframeNoSpaces}${i}`).sparkline(cs_number, {
          type: "line",
          spotRadius: 0,
          disableInteraction: true,
          height: "15",
        });
      }
    }
  }
}
function renderMoversXY(containerId, movers, subtitle, exchange, daysStr, type = "") {
  if (!containerId || !movers) return;
  var cs = [];
  var chartcount = 0;
  var t1 = "Nearest to 250-Day High (%)";
  var t2 = "Most Gain from 250-Day Low (%)";
  var t3 = "Nearest to 250-Day Low (%)";
  var t4 = "Most Loss from 250-Day High (%)";
  var t5 = "No 250-Day Highs found.";
  var t6 = "No 250-Day Highs found.";
  var t7 = "No 250-Day Highs found.";
  var t8 = "No 250-Day Highs found.";
  var pre_sign = "+";
  var pre_sign2 = "";
  var post_sign = "%";
  var colorRed = "";
  var colorGreen = "";
  var sparktype = type;
  if (sparktype === "") sparktype = "HL";
  if (type == "RSI") {
    t1 = "Strongest Weekly RSI";
    t2 = "Strongest Daily RSI";
    t3 = "Weakest Weekly RSI";
    t4 = "Weakest Daily RSI";
    t5 = "No Weekly RSI found";
    t6 = "No Daily RSI found";
    pre_sign = "";
    post_sign = "";
  } else if (type == "MA200" || type == "MA250") {
    t1 = "Most Gain above " + type + " (%)";
    t2 = "Most Gain above MA50 (%)";
    t3 = "Most Loss below " + type + " (%)";
    t4 = "Most Loss below MA50 (%)";
    t5 = "No " + type + " found";
    t6 = "No MA50 found";
    pre_sign = "";
    pre_sign2 = "+";
    post_sign = "%";
    colorRed = "color:red";
    colorGreen = "color:green";
  }
  let html = `\n        <div style="text-align:center; margin:15px 0 10px 0;font-size:12px">\n            ${addWeekday(subtitle, daysStr)}\n        </div>\n        <div style="display:flex; flex-wrap:wrap; justify-content:center; gap:20px;">\n            <div style="flex:1 1 300px; min-width:300px; max-width:550px; margin:0px 20px 20px 20px;">\n                <h4 style="text-align:center;color:#444444">${t1}</h4>\n    `;
  if (movers.topHigh10 && movers.topHigh10.length > 0) {
    html += "<table border='0' cellspacing='0' cellpadding='4'>";
    movers.topHigh10.forEach((item) => {
      const yVal = item.y !== null ? parseFloat(item.y).toFixed(1) : "N/A";
      let nameHtml = item.name.startsWith(item.code)
        ? item.name.replace(
            new RegExp("^" + item.code),
            `<a href="stockinfo?code=${item.code}" target="_blank" style="font-weight:500">${item.code}</a>`,
          )
        : item.name;
      html += `<tr><td>${nameHtml}</td><td><a href="stockinfo?code=${item.code}" target="_blank"><span style="cursor:pointer" title="6-month chart" id="sparkline${exchange}${sparktype}${chartcount}"></span></a></td><td style="font-weight:550;${colorGreen}">${pre_sign2}${yVal}${post_sign}</td></tr>`;
      var closeSeries = item.s;
      closeSeries = closeSeries.endsWith("," + item.close) ? closeSeries : closeSeries + "," + item.close;
      cs.push(closeSeries.split(","));
      chartcount++;
    });
    html += "</table>";
  } else {
    html += `<p>${t5}</p>`;
  }
  html += `\n            </div>\n            <div style="flex:1 1 300px; min-width:300px; max-width:550px; margin:0px 20px 20px 20px;">\n                <h4 style="text-align:center;color:#444444">${t2}</h4>\n    `;
  if (movers.topLow10 && movers.topLow10.length > 0) {
    html += "<table border='0' cellspacing='0' cellpadding='4'>";
    movers.topLow10.forEach((item) => {
      const xVal = item.x !== null ? parseFloat(item.x).toFixed(1) : "N/A";
      let nameHtml = item.name.startsWith(item.code)
        ? item.name.replace(
            new RegExp("^" + item.code),
            `<a href="stockinfo?code=${item.code}" target="_blank" style="font-weight:500">${item.code}</a>`,
          )
        : item.name;
      html += `<tr><td>${nameHtml}</td><td><a href="stockinfo?code=${item.code}" target="_blank"><span style="cursor:pointer" title="6-month chart" id="sparkline${exchange}${sparktype}${chartcount}"></span></a></td><td style="font-weight:550;${colorGreen}">${pre_sign}${pre_sign2}${xVal}${post_sign}</td></tr>`;
      var closeSeries = item.s;
      closeSeries = closeSeries.endsWith("," + item.close) ? closeSeries : closeSeries + "," + item.close;
      cs.push(closeSeries.split(","));
      chartcount++;
    });
    html += "</table>";
  } else {
    html += `<p>${t6}</p>`;
  }
  html += `\n            </div>\n        </div>\n    `;
  let html2 = `\n        <div style="display:flex; flex-wrap:wrap; justify-content:center; gap:20px;">\n            <div style="flex:1 1 300px; min-width:300px; max-width:550px; margin:0px 20px 20px 20px;">\n                <h4 style="text-align:center;color:#444444">${t3}</h4>\n    `;
  if (type !== "") {
    if (movers.bottomHigh10 && movers.bottomHigh10.length > 0) {
      html2 += "<table border='0' cellspacing='0' cellpadding='4'>";
      movers.bottomHigh10.forEach((item) => {
        const yVal = item.y !== null ? parseFloat(item.y).toFixed(1) : "N/A";
        let nameHtml = item.name.startsWith(item.code)
          ? item.name.replace(
              new RegExp("^" + item.code),
              `<a href="stockinfo?code=${item.code}" target="_blank" style="font-weight:500">${item.code}</a>`,
            )
          : item.name;
        html2 += `<tr><td>${nameHtml}</td><td><a href="stockinfo?code=${item.code}" target="_blank"><span style="cursor:pointer" title="6-month chart" id="sparkline${exchange}${sparktype}${chartcount}"></span></a></td><td style="font-weight:550;${colorRed}">${yVal}${post_sign}</td></tr>`;
        var closeSeries = item.s;
        closeSeries = closeSeries.endsWith("," + item.close) ? closeSeries : closeSeries + "," + item.close;
        cs.push(closeSeries.split(","));
        chartcount++;
      });
      html2 += "</table>";
    } else {
      html2 += `<p>${t6}</p>`;
    }
    html2 += `\n                </div>\n                <div style="flex:1 1 300px; min-width:300px; max-width:550px; margin:0px 20px 20px 20px;">\n                    <h4 style="text-align:center;color:#444444">${t4}</h4>\n        `;
    if (movers.bottomLow10 && movers.bottomLow10.length > 0) {
      html2 += "<table border='0' cellspacing='0' cellpadding='4'>";
      movers.bottomLow10.forEach((item) => {
        const xVal = item.x !== null ? parseFloat(item.x).toFixed(1) : "N/A";
        let nameHtml = item.name.startsWith(item.code)
          ? item.name.replace(
              new RegExp("^" + item.code),
              `<a href="stockinfo?code=${item.code}" target="_blank" style="font-weight:500">${item.code}</a>`,
            )
          : item.name;
        html2 += `<tr><td>${nameHtml}</td><td><a href="stockinfo?code=${item.code}" target="_blank"><span style="cursor:pointer" title="6-month chart" id="sparkline${exchange}${sparktype}${chartcount}"></span></a></td><td style="font-weight:550;${colorRed}">${pre_sign}${xVal}${post_sign}</td></tr>`;
        var closeSeries = item.s;
        closeSeries = closeSeries.endsWith("," + item.close) ? closeSeries : closeSeries + "," + item.close;
        cs.push(closeSeries.split(","));
        chartcount++;
      });
      html2 += "</table>";
    } else {
      html2 += `<p>${t5}</p>`;
    }
    html2 += `\n                </div>\n            </div>\n        `;
  } else {
    if (movers.bottomLow10 && movers.bottomLow10.length > 0) {
      html2 += "<table border='0' cellspacing='0' cellpadding='4'>";
      movers.bottomLow10.forEach((item) => {
        const xVal = item.x !== null ? parseFloat(item.x).toFixed(1) : "N/A";
        let nameHtml = item.name.startsWith(item.code)
          ? item.name.replace(
              new RegExp("^" + item.code),
              `<a href="stockinfo?code=${item.code}" target="_blank" style="font-weight:500">${item.code}</a>`,
            )
          : item.name;
        html2 += `<tr><td>${nameHtml}</td><td><a href="stockinfo?code=${item.code}" target="_blank"><span style="cursor:pointer" title="6-month chart" id="sparkline${exchange}${sparktype}${chartcount}"></span></a></td><td style="font-weight:550">${pre_sign}${xVal}${post_sign}</td></tr>`;
        var closeSeries = item.s;
        closeSeries = closeSeries.endsWith("," + item.close) ? closeSeries : closeSeries + "," + item.close;
        cs.push(closeSeries.split(","));
        chartcount++;
      });
      html2 += "</table>";
    } else {
      html2 += `<p>${t5}</p>`;
    }
    html2 += `\n                </div>\n                <div style="flex:1 1 300px; min-width:300px; max-width:550px; margin:0px 20px 20px 20px;">\n                    <h4 style="text-align:center;color:#444444">${t4}</h4>\n        `;
    if (movers.bottomHigh10 && movers.bottomHigh10.length > 0) {
      html2 += "<table border='0' cellspacing='0' cellpadding='4'>";
      movers.bottomHigh10.forEach((item) => {
        const yVal = item.y !== null ? parseFloat(item.y).toFixed(1) : "N/A";
        let nameHtml = item.name.startsWith(item.code)
          ? item.name.replace(
              new RegExp("^" + item.code),
              `<a href="stockinfo?code=${item.code}" target="_blank" style="font-weight:500">${item.code}</a>`,
            )
          : item.name;
        html2 += `<tr><td>${nameHtml}</td><td><a href="stockinfo?code=${item.code}" target="_blank"><span style="cursor:pointer" title="6-month chart" id="sparkline${exchange}${sparktype}${chartcount}"></span></a></td><td style="font-weight:550">${yVal}${post_sign}</td></tr>`;
        var closeSeries = item.s;
        closeSeries = closeSeries.endsWith("," + item.close) ? closeSeries : closeSeries + "," + item.close;
        cs.push(closeSeries.split(","));
        chartcount++;
      });
      html2 += "</table>";
    } else {
      html2 += `<p>${t6}</p>`;
    }
    html2 += `\n                </div>\n            </div>\n        `;
  }
  const container = document.getElementById(containerId);
  if (container) container.innerHTML = html + html2;
  for (var i = 0; i < cs.length; i++) {
    if (cs[i] !== null && cs[i] != undefined && cs[i].length > 0) {
      var cs_number = cs[i].map(Number);
      if (cs_number !== null && cs_number != undefined && cs_number.length > 0)
        $(`#sparkline${exchange}${sparktype}${i}`).sparkline(cs_number, {
          type: "line",
          spotRadius: 0,
          disableInteraction: true,
          height: "15",
        });
    }
  }
}
function addWeekday(str, str2 = "") {
  const parts = str.split(",");
  if (parts.length < 2) return str;
  const exchange = parts[0].trim();
  const dateStr = parts[1].trim();
  const date = new Date(dateStr);
  if (isNaN(date)) return str;
  const weekdays = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];
  const dayAbbr = weekdays[date.getUTCDay()];
  if (str2 === "") return `${exchange}, ${dateStr} ${dayAbbr}`;
  return `${exchange}, ${str2}, ${dateStr} ${dayAbbr}`;
}
