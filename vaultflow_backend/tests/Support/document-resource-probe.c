/* Synthetic CI probe; deliberately no PHP extension or procfs dependency. */
#include <sys/resource.h>
#include <stdio.h>
#include <fcntl.h>
#include <unistd.h>
#include <errno.h>

int main(void) {
    struct rlimit a, c, n;
    if (getrlimit(RLIMIT_AS,&a) || getrlimit(RLIMIT_CORE,&c) || getrlimit(RLIMIT_NOFILE,&n)) return 1;
    int fd = open("/proc/self/limits",O_RDONLY);
    int denied = fd < 0 && (errno == EACCES || errno == EPERM);
    if (fd >= 0) close(fd);
    printf("[%llu,%llu,%llu,%llu,%llu,%llu,%s]\n",
        (unsigned long long)a.rlim_cur,(unsigned long long)a.rlim_max,
        (unsigned long long)c.rlim_cur,(unsigned long long)c.rlim_max,
        (unsigned long long)n.rlim_cur,(unsigned long long)n.rlim_max,
        denied ? "true" : "false");
    return 0;
}
